<?php

namespace App\Tests;

use PHPUnit\Framework\TestCase;
use App\Entity\JeuVideo;
use App\Entity\Utilisateur;
use App\Entity\Collect;
use App\Enum\StatutJeuEnum;

class JeuVideoTest extends TestCase
{
    public function two_players_can_have_the_same_video_game(): void
    {
        $jeu1 = new JeuVideo();
        $jeu1->setTitre('Jeu 1');
        $jeu1->setPrix(59.99);

        $jeu2 = new JeuVideo();
        $jeu2->setTitre('Jeu 1');
        $jeu2->setPrix(59.99);

        $utilisateur1 = new Utilisateur();
        $utilisateur1->setPseudo('Joueur 1');

        $utilisateur2 = new Utilisateur();
        $utilisateur2->setPseudo('Joueur 2');

        $collect1 = new Collect();
        $collect1->setUtilisateur($utilisateur1);
        $collect1->setJeuVideo($jeu1);

        $collect2 = new Collect();
        $collect2->setUtilisateur($utilisateur2);
        $collect2->setJeuVideo($jeu2);

        $this->assertEquals($jeu1, $jeu2);
    }

    public function test_statut_enum(): void
    {
        $statut = StatutJeuEnum::PLATINE;

        $this->assertEquals('Platine', $statut->getLabel());

        $statut = StatutJeuEnum::VENDU;

        $this->assertEquals('Vendu', $statut->getLabel());
    }

    public function test_video_game_can_only_have_one_editor(): void
    {
        $jeu = new JeuVideo();
        $jeu->setTitre('Jeu 1');
        $jeu->setPrix(59.99);

        $editeur1 = new \App\Entity\Editeur();
        $editeur1->setNom('Editeur 1');

        $editeur2 = new \App\Entity\Editeur();
        $editeur2->setNom('Editeur 2');

        $jeu->setEditeur($editeur1);
        $this->assertEquals($editeur1, $jeu->getEditeur());

        // Attempt to set a different editor
        $jeu->setEditeur($editeur2);
        $this->assertEquals($editeur2, $jeu->getEditeur());
    }

    public function test_video_game_can_be_remove_of_a_collection(): void
    {
        $jeu = new JeuVideo();
        $jeu->setTitre('Jeu 1');
        $jeu->setPrix(59.99);

        $utilisateur = new Utilisateur();
        $utilisateur->setPseudo('Joueur 1');

        $collect = new Collect();
        $collect->setUtilisateur($utilisateur);
        $collect->setJeuVideo($jeu);

        // Remove the game from the collection
        $jeu->removeCollect($collect);
        $this->assertFalse($jeu->getCollects()->contains($collect));
    }
}
