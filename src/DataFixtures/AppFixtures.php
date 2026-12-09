<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Materiel;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Entity\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $passwordHasher
    ) {}
    public function load(ObjectManager $manager): void
    {
        // 1. Création des 4 catégories
        $nomsCategories = [
            'Informatique',
            'Audiovisuel',
            'Électronique',
            'Accessoires',
        ];

        $categories = [];
        foreach ($nomsCategories as $nom) {
            $categorie = new Categorie();
            $categorie->setNom($nom);
            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        // 2. Création des 10 matériels
        $donneesMateriels = [
            ['PC Portable Dell Latitude', 'MAT-0001', 'Ordinateur portable 15 pouces, 16 Go RAM, SSD 512 Go.', '2024-09-01', 'Informatique'],
            ['PC Portable Lenovo ThinkPad', 'MAT-0002', 'Ordinateur portable 14 pouces pour le développement.', '2025-01-15', 'Informatique'],
            ['Tablette iPad Air', 'MAT-0003', null, '2024-11-20', 'Informatique'],
            ['Vidéoprojecteur Epson', 'MAT-0004', 'Vidéoprojecteur Full HD avec câble HDMI fourni.', '2023-06-10', 'Audiovisuel'],
            ['Caméra Sony Handycam', 'MAT-0005', 'Caméra numérique HD avec trépied.', '2024-03-05', 'Audiovisuel'],
            ['Micro-cravate Rode', 'MAT-0006', null, null, 'Audiovisuel'],
            ['Kit Arduino Uno', 'MAT-0007', 'Kit complet avec carte Uno, breadboard, LEDs et capteurs.', '2025-02-10', 'Électronique'],
            ['Raspberry Pi 5', 'MAT-0008', 'Nano-ordinateur 8 Go avec alimentation officielle.', '2025-09-01', 'Électronique'],
            ['Multimètre numérique', 'MAT-0009', null, null, 'Électronique'],
            ['Adaptateur USB-C vers HDMI', 'MAT-0010', 'Adaptateur multiports HDMI + USB 3.0.', null, 'Accessoires'],
        ];

        foreach ($donneesMateriels as [$nom, $reference, $description, $dateAchat, $nomCat]) {
            $materiel = new Materiel();
            $materiel->setNom($nom);
            $materiel->setReference($reference);
            $materiel->setDescription($description);
            if ($dateAchat !== null) {
                $materiel->setDateAchat(new \DateTimeImmutable($dateAchat));
            }
            $materiel->setCategorie($categories[$nomCat]);

            $manager->persist($materiel);
        }

        $comptes = [
            ['admin@gestmat.fr', ['ROLE_ADMIN']],
            ['gestion@gestmat.fr', ['ROLE_GESTIONNAIRE']],
            ['eleve@gestmat.fr', []],
            ['eleve2@gestmat.fr', []],
        ];

        foreach ($comptes as [$email, $roles]) {
            $user = new User();
            $user->setEmail($email);
            $user->setRoles($roles);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'motdepasse'));
            $manager->persist($user);
        }

        $manager->flush();
    }
}