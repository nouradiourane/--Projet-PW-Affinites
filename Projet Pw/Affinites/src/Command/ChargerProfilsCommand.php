<?php

namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:charger-profils',
    description: 'Charge les profils de démonstration sans créer de doublons.',
)]
class ChargerProfilsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        // Quelques profils de départ pour pouvoir tester l'application sans les créer un par un.
        $donnees = [
            ["Lune29", "1998-05-12", "Brest", "Cinéma et randonnée."],
            ["Pixel35", "1995-11-03", "Rennes", "Jeux et cuisine."],
            ["Maree29", "2000-02-18", "Brest", "Musique et voile."],
            ["Escapade", "1993-08-21", "Quimper", "Voyages et lecture."],
            ["OumaRennes", "2001-04-15", "Rennes", "Programmation et voyages."],
            ["Nature29", "1990-07-22", "Brest", "Nature et photographie."],
            ["Code35", "1999-10-08", "Rennes", "Informatique et sport."],
            ["Voyageur29", "1988-03-19", "Quimper", "Découvrir de nouveaux pays."],
            ["Musique35", "2002-06-11", "Rennes", "Musique et cinéma."],
            ["Lecture29", "1997-12-05", "Brest", "Lecture et randonnée."],
            ["Soleil29", "1994-09-17", "Quimper", "Plage et cuisine."],
            ["Etoile35", "2000-01-25", "Rennes", "Danse et voyages."],
        ];

        $repo = $this->em->getRepository(Profil::class);

        // On vérifie le pseudo pour ne pas insérer deux fois les mêmes profils.
        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(["pseudo" => $pseudo])) {
                continue;
            }

            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
            
        }

        // Les profils ajoutés sont envoyés en base en une seule fois.
        $this->em->flush();
        
        $output->writeln("Profils enregistrés.");

        return Command::SUCCESS;
    }
}