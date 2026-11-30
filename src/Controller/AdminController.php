<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Service\BookingService;
use App\Service\RoutePlanner;
use App\Service\VehicleService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

final class AdminController extends AbstractController
{
    private const TYPES = ['users' => User::class, 'cities' => City::class, 'vehicles' => Vehicle::class, 'trips' => Trip::class, 'bookings' => Booking::class, 'reviews' => Review::class];

    #[Route('/admin', name: 'admin', methods: ['GET'])]
    #[Route('/admin/{type<users|cities|vehicles|trips|bookings|reviews>}', name: 'admin_list', methods: ['GET'])]
    public function index(Request $r, EntityManagerInterface $em, string $type = 'trips'): Response
    {
        $page = max(1, $r->query->getInt('page', 1));
        $q = mb_substr(trim($r->query->getString('q')), 0, 100);
        $qb = $em->createQueryBuilder()->select('e')->from(self::TYPES[$type], 'e');
        if ($q) {
            $field = match ($type) {
                'users' => 'email','cities' => 'name','vehicles' => 'model','reviews' => 'comment',default => 'status',
            };
            $qb->where('e.'.$field.' LIKE :q')->setParameter('q', '%'.$q.'%');
        }
        $count = (int) (clone $qb)->select('COUNT(e.id)')->getQuery()->getSingleScalarResult();
        $rows = $qb->orderBy('e.id', 'DESC')->setFirstResult(($page - 1) * 15)->setMaxResults(15)->getQuery()->getResult();
        $stats = [];
        foreach (self::TYPES as $key => $class) {
            $stats[$key] = $em->getRepository($class)->count([]);
        }
        $stats['paid'] = (int) $em->getConnection()->fetchOne("SELECT COALESCE(SUM(amount_cents),0) FROM payment WHERE status='paid'");

        return $this->render('admin/index.html.twig', ['type' => $type, 'rows' => $rows, 'page' => $page, 'pages' => (int) ceil($count / 15), 'total' => $count, 'stats' => $stats]);
    }

    #[Route('/admin/{type<users|cities|vehicles>}/edit/{id<\d+>}', name: 'admin_edit', methods: ['GET', 'POST'])]
    #[Route('/admin/cities/new', name: 'admin_city_new', defaults: ['type' => 'cities', 'id' => null], methods: ['GET', 'POST'])]
    public function edit(string $type, ?int $id, Request $r, EntityManagerInterface $em, RoutePlanner $planner, VehicleService $vehicles): Response
    {
        $object = $id ? $em->find(self::TYPES[$type], $id) : new City();
        if (!$object) {
            throw $this->createNotFoundException();
        }
        if (($object instanceof City && $id && $em->getRepository(TripStop::class)->count(['city' => $object])) || ($object instanceof Vehicle && $em->getRepository(Trip::class)->count(['vehicle' => $object]))) {
            $this->addFlash('error', 'Objet référencé par un trajet : modification structurelle interdite.');

            return $this->redirectToRoute('admin_list', ['type' => $type]);
        }
        // Geocoding is a lookup, not submission of the city persistence form.
        if ($object instanceof City && $r->isMethod('POST') && 'geocode' === $r->request->getString('_action')) {
            $submitted = $r->request->all('form');
            if (!$this->isCsrfTokenValid('form', is_string($submitted['_token'] ?? null) ? $submitted['_token'] : '')) {
                throw $this->createAccessDeniedException('Formulaire expiré.');
            }
            $name = is_string($submitted['name'] ?? null) ? mb_substr(trim($submitted['name']), 0, 100) : '';
            $params = $id ? ['type' => 'cities', 'id' => $id] : [];
            $params['prefill_name'] = $name;
            try {
                $geo = $planner->geocode($name);
                if ($geo) {
                    $params['prefill_lat'] = $geo['latitude'];
                    $params['prefill_lon'] = $geo['longitude'];
                    $this->addFlash('success', 'Coordonnées Nominatim préremplies. Vérifiez puis enregistrez la ville.');
                } else {
                    $this->addFlash('error', 'Géocodage indisponible ou ville introuvable. Vous pouvez saisir les coordonnées manuellement.');
                }
            } catch (\DomainException $e) {
                $this->addFlash('error', $e->getMessage());
            }

            return $this->redirectToRoute($id ? 'admin_edit' : 'admin_city_new', $params, 303);
        }
        if ($object instanceof City && $r->isMethod('GET') && $r->query->has('prefill_name')) {
            $object->name = $r->query->getString('prefill_name');
            $object->latitude = $r->query->getString('prefill_lat', $object->latitude);
            $object->longitude = $r->query->getString('prefill_lon', $object->longitude);
        }
        $builder = $this->createFormBuilder(null, ['data_class' => null]);
        if ($object instanceof User) {
            $builder->add('name', TextType::class, ['label' => 'Nom', 'data' => $object->name, 'constraints' => [new Assert\Length(min: 2, max: 100)]])->add('email', EmailType::class, ['label' => 'Email', 'data' => $object->email, 'constraints' => [new Assert\Email(), new Assert\NotBlank(), new Assert\Length(max: 180)]])->add('admin', CheckboxType::class, ['label' => 'Administrateur', 'required' => false, 'data' => in_array('ROLE_ADMIN', $object->getRoles(), true)]);
        } elseif ($object instanceof City) {
            $builder->add('name', TextType::class, ['label' => 'Ville marocaine', 'data' => $object->name, 'constraints' => [new Assert\Length(min: 2, max: 100)]])->add('latitude', NumberType::class, ['label' => 'Latitude', 'scale' => 7, 'data' => (float) $object->latitude, 'constraints' => [new Assert\NotNull(), new Assert\Range(min: 20, max: 37)]])->add('longitude', NumberType::class, ['label' => 'Longitude', 'scale' => 7, 'data' => (float) $object->longitude, 'constraints' => [new Assert\NotNull(), new Assert\Range(min: -18, max: 0)]]);
        } else {
            $builder->add('model', TextType::class, ['label' => 'Modèle', 'data' => $object->model, 'constraints' => [new Assert\Length(min: 1, max: 100)]])->add('color', TextType::class, ['label' => 'Couleur', 'data' => $object->color, 'constraints' => [new Assert\Length(min: 1, max: 40)]])->add('seats', IntegerType::class, ['label' => 'Places', 'data' => $object->seats, 'constraints' => [new Assert\NotNull(), new Assert\Range(min: 1, max: 8)]]);
        }
        $form = $builder->getForm();
        $form->handleRequest($r);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            if ($object instanceof User) {
                if ($object->id === $this->getUser()->id && !$data['admin']) {
                    $form->addError(new FormError('Vous ne pouvez pas retirer votre propre accès administrateur.'));
                } else {
                    $existing = $em->getRepository(User::class)->findOneBy(['email' => mb_strtolower($data['email'])]);
                    if ($existing && $existing->id !== $object->id) {
                        $form->addError(new FormError('Email déjà utilisé.'));
                    } else {
                        $object->name = $data['name'];
                        $object->email = mb_strtolower($data['email']);
                        $object->roles = $data['admin'] ? ['ROLE_ADMIN'] : [];
                    }
                }
            } elseif ($object instanceof City) {
                $existing = $em->getRepository(City::class)->findOneBy(['name' => $data['name']]);
                if ($existing && $existing->id !== $object->id) {
                    $form->addError(new FormError('Ville déjà enregistrée.'));
                } else {
                    $object->name = $data['name'];
                    $object->latitude = (string) $data['latitude'];
                    $object->longitude = (string) $data['longitude'];
                }
            } else {
                $submitted = clone $object;
                $submitted->model = $data['model'];
                $submitted->color = $data['color'];
                $submitted->seats = $data['seats'];
                try {
                    $object = $vehicles->save($this->getUser(), $submitted, $object->id);
                } catch (\DomainException $e) {
                    $form->addError(new FormError($e->getMessage()));
                }
            }
            if (0 === count($form->getErrors(true))) {
                $em->persist($object);
                $em->flush();
                $this->addFlash('success', 'Modification enregistrée.');

                return $this->redirectToRoute('admin_list', ['type' => $type]);
            }
        }

        return $this->render('shared/form.html.twig', ['form' => $form, 'title' => 'Gestion · '.$type, 'eyebrow' => 'Administration', 'description' => 'Les objets utilisés par des trajets sont conservés pour protéger leur historique.', 'submit' => 'Enregistrer', 'geocode' => $object instanceof City]);
    }

    #[Route('/admin/{type<users|cities|vehicles|reviews>}/{id<\d+>}/delete', name: 'admin_delete', methods: ['POST'])]
    public function delete(string $type, int $id, Request $r, EntityManagerInterface $em, VehicleService $vehicles): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$type.$id, $r->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        $object = $em->find(self::TYPES[$type], $id);
        if (!$object) {
            throw $this->createNotFoundException();
        }
        if ($object instanceof User && $object->id === $this->getUser()->id) {
            $this->addFlash('error', 'Votre propre compte doit rester actif.');
        } else {
            try {
                if ($object instanceof Vehicle) {
                    $vehicles->delete($this->getUser(), $object->id);
                } else {
                    $em->remove($object);
                    $em->flush();
                } $this->addFlash('success', 'Objet supprimé.');
            } catch (\DomainException $e) {
                $this->addFlash('error', $e->getMessage());
            } catch (\Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException) {
                $this->addFlash('error', 'Cet objet est référencé : suppression interdite pour conserver l’historique.');
            }
        }

        return $this->redirectToRoute('admin_list', ['type' => $type]);
    }

    #[Route('/admin/bookings/{id<\d+>}/cancel', name: 'admin_booking_cancel', methods: ['POST'])]
    public function cancel(Booking $booking, Request $r, BookingService $service): Response
    {
        if (!$this->isCsrfTokenValid('cancel'.$booking->id, $r->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
        try {
            $service->cancel($booking->id, $this->getUser());
            $this->addFlash('success', 'Réservation remboursée (simulation).');
        } catch (\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('admin_list', ['type' => 'bookings']);
    }
}
