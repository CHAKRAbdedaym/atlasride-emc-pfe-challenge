<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationType;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $auth): Response
    {
        return $this->render('security/login.html.twig', ['error' => $auth->getLastAuthenticationError(), 'last_username' => $auth->getLastUsername()]);
    }

    #[Route('/deconnexion', name: 'logout', methods: ['GET', 'POST'])]
    public function logout(): never
    {
        throw new \LogicException('Handled by Security.');
    }

    #[Route('/inscription', name: 'register', methods: ['GET', 'POST'])]
    public function register(Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationType::class, $user);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $user->email = mb_strtolower(trim($user->email));
            if ($em->getRepository(User::class)->findOneBy(['email' => $user->email])) {
                $form->get('email')->addError(new FormError('Cette adresse est déjà utilisée.'));
            } else {
                $user->password = $hasher->hashPassword($user, $form->get('plainPassword')->getData());
                try {
                    $em->persist($user);
                    $em->flush();
                    $this->addFlash('success', 'Compte créé. Vous pouvez vous connecter.');

                    return $this->redirectToRoute('login');
                } catch (UniqueConstraintViolationException) {
                    $form->get('email')->addError(new FormError('Cette adresse est déjà utilisée.'));
                }
            }
        }

        return $this->render('shared/form.html.twig', ['form' => $form, 'title' => 'Votre prochaine route commence ici.', 'eyebrow' => 'Créer un compte', 'description' => 'Un seul compte pour voyager et proposer vos trajets.', 'submit' => 'Créer mon compte']);
    }
}
