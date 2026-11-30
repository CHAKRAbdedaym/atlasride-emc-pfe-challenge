const {test,expect}=require('@playwright/test');
test('runtime déployé : pages, géocodage explicite, déconnexion et mobile',async({browser,page})=>{
 const errors=[];page.on('pageerror',e=>errors.push(e.message));page.on('console',m=>{if(m.type()==='error')errors.push(m.text());});
 const health=await page.request.get('/health');expect(health.ok()).toBeTruthy();expect(await health.json()).toEqual({status:'ok'});
 await page.goto('/');await expect(page.getByRole('heading',{level:1})).toContainText('La même route');await page.screenshot({path:'docs/screenshots/accueil-desktop.png',fullPage:true});
 await page.locator('.card-route').first().click();await expect(page.locator('.leaflet-container')).toBeVisible();await expect(page.getByLabel('Je monte à')).toBeVisible();
 await page.goto('/connexion');await page.getByLabel('Adresse email').fill('admin@atlasride.example');await page.getByLabel('Mot de passe',{exact:true}).fill('AtlasRide-Demo-2026!');await page.getByRole('button',{name:'Se connecter'}).click();await expect(page).toHaveURL(/dashboard/);
 await page.goto('/admin/cities/new');await page.getByLabel('Ville marocaine').fill('Agadir');await page.getByRole('button',{name:'Rechercher les coordonnées'}).click();await expect(page.locator('main')).toContainText(/Coordonnées Nominatim|Géocodage indisponible/);
 if(process.env.REAL_API==='1')await expect(page.locator('main')).toContainText('Coordonnées Nominatim');
 await page.getByRole('link',{name:'Déconnexion'}).click();await expect(page).toHaveURL(/\/$/);await page.goto('/dashboard');await expect(page).toHaveURL(/connexion/);
 const mobile=await browser.newContext({viewport:{width:390,height:844},isMobile:true,locale:'fr-FR'});const mp=await mobile.newPage();await mp.goto('/');await mp.screenshot({path:'docs/screenshots/accueil-mobile.png',fullPage:true});expect(await mp.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBeTruthy();await mobile.close();
 expect(errors).toEqual([]);
});
