<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\JeuVideoRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use App\Repository\GenreRepository;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\Connection;


#[Route('/api')]
final class ApiController extends AbstractController
{

    #[Route('/jeu_video', methods: ['GET'])]
    public function jeuVideo(JeuVideoRepository $jeuVideoRepository): JsonResponse
    {
        $jeuVideo = $jeuVideoRepository->findAll();

        return $this->json([
            'success' => true,
            'data' => array_map(fn($jeu) => [
                'id' => $jeu->getId(),
                'titre' => $jeu->getTitre(),
                'developpeur' => $jeu->getDeveloppeur(),
                'description' => $jeu->getDescription(),
                'prix' => $jeu->getPrix(),
                'dateSortie' => $jeu->getDateSortie()?->format('Y-m-d'),
                'image' => $jeu->getImageUrl(),
                'editeur' => $jeu->getEditeur() ? [
                    'id' => $jeu->getEditeur()->getId(),
                    'nom' => $jeu->getEditeur()->getNom(),
                ] : null,
            ], $jeuVideo)
        ]);
    }


    #[Route('/jeu_video/{id}', methods: ['GET'])]
    public function jeuVideobyid(JeuVideoRepository $jeuVideoRepository, int $id): JsonResponse
    {
        $jeuVideo = $jeuVideoRepository->find($id);

        if (!$jeuVideo) {
            return $this->json([
                'success' => false,
                'message' => 'Jeu vidéo non trouvé'
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => [
                'id' => $jeuVideo->getId(),
                'titre' => $jeuVideo->getTitre(),
                'developpeur' => $jeuVideo->getDeveloppeur(),
                'description' => $jeuVideo->getDescription(),
                'prix' => $jeuVideo->getPrix(),
                'dateSortie' => $jeuVideo->getDateSortie()?->format('Y-m-d'),
                'image' => $jeuVideo->getImageUrl(),
                'editeur' => $jeuVideo->getEditeur() ? [
                    'id' => $jeuVideo->getEditeur()->getId(),
                    'nom' => $jeuVideo->getEditeur()->getNom(),
                ] : null,
            ]
        ]);
    }

    #[Route('/genre', methods: ['GET'])]
    public function genre(GenreRepository $genreRepository): JsonResponse
    {
        $genres = $genreRepository->findAll();
        

        return $this->json([
            'success' => true,
            'data' => array_map(fn($genre) => [
                'id' => $genre->getId(),
                'nom' => $genre->getNom(),
                'description' => $genre->getDescription(),
                'isActif' => $genre->isActif(),
                'jeuVideos' => array_map(fn($jeu) => [
                    'id' => $jeu->getId(),
                    'Titre' => $jeu->getTitre(),
                    'description' => $jeu->getDescription(),
                    'prix' => $jeu->getPrix(),
                    'dateSortie' => $jeu->getDateSortie()?->format('Y-m-d'),
                    'image' => $jeu->getImageUrl(),
                ], $genre->getJeuVideos()->toArray())
            ], $genres)
        ]);
    }

    #[Route('/genre/{id}', methods: ['GET'])]
    public function genreById(GenreRepository $genreRepository, int $id): JsonResponse
    {
        $genre = $genreRepository->find($id);

        if (!$genre) {
            return $this->json([
                'success' => false,
                'message' => 'Genre non trouvé'
            ], 404);
        }

        return $this->json([
            'success' => true,
            'data' => [
                'id' => $genre->getId(),
                'nom' => $genre->getNom(),
                'description' => $genre->getDescription(),
                'isActif' => $genre->isActif(),
                'jeuVideos' => array_map(fn($jeu) => [
                    'id' => $jeu->getId(),
                    'Titre' => $jeu->getTitre(),
                    'description' => $jeu->getDescription(),
                    'prix' => $jeu->getPrix(),
                    'dateSortie' => $jeu->getDateSortie()?->format('Y-m-d'),
                    'image' => $jeu->getImageUrl(),
                ], $genre->getJeuVideos()->toArray())
            ]
        ]);
    }


    #[Route('/jeu_video/user/{id}', methods: ['GET'])]
    public function jeuVideoByUser(UtilisateurRepository $utilisateurRepository, int $id): JsonResponse
    {
        $utilisateur = $utilisateurRepository->find($id);

        if (!$utilisateur) {
            return $this->json([
                'success' => false,
                'message' => 'Utilisateur non trouvé'
            ], 404);
        }
        
        $collects = $utilisateur->getCollects()->toArray();

        return $this->json([
            'success' => true,
            'count' => count($collects),
            'data' => array_map(fn($collect) => [
                'id' => $collect->getJeuVideo()->getId(),
                'titre' => $collect->getJeuVideo()->getTitre(),
                'description' => $collect->getJeuVideo()->getDescription(),
                'prix' => $collect->getJeuVideo()->getPrix(),
                'dateSortie' => $collect->getJeuVideo()->getDateSortie()?->format('Y-m-d'),
                'image' => $collect->getJeuVideo()->getImageUrl(),
                'statut' => $collect->getStatut()->value,
                'prixAchat' => $collect->getPrixAchat(),
                'dateAchat' => $collect->getDateAchat()?->format('Y-m-d'),
            ], $collects)
        ]);
    }

    #[Route('/genre/{id}', methods: ['DELETE'])]
    public function deleteGenreById(GenreRepository $genreRepository, EntityManagerInterface $entityManager, int $id): JsonResponse
    {
        $genre = $genreRepository->find($id);

        if (!$genre) {
            return $this->json([
                'success' => false,
                'message' => 'Genre non trouvé'
            ], 404);
        }

        if (!$genre->getJeuVideos()->isEmpty()) {
            return $this->json([
                'success' => false,
                'message' => 'Impossible de supprimer ce genre : il est encore utilisé par au moins un jeu vidéo.'
            ], Response::HTTP_CONFLICT);
        }

        $entityManager->remove($genre);
        $entityManager->flush();

        return $this->json([
            'success' => true,
            'message' => 'Genre supprimé avec succès'
        ]);
    }

    #[Route('/ping', methods: ['GET'])]
    public function ping(): JsonResponse
    {
        return $this->json([
            'message' => 'Pong'
        ], 200);
    }

    #[Route('/healthcheck', methods: ['GET'])]
    public function healthcheck(Connection $connection): JsonResponse
    {
        $checks = [];

        // 1. Base de données : on exécute une requête minimale
        $debut = microtime(true);
        try {
            $connection->executeQuery('SELECT 1');
            $checks['database'] = [
                'status' => 'ok',
                'latenceMs' => round((microtime(true) - $debut) * 1000, 2),
            ];
        } catch (\Throwable $e) {
            $checks['database'] = [
                'status' => 'error',
                'message' => 'Impossible d\'accéder à la base de données',
            ];
        }

        // 2. Système de fichiers : dossiers dans lesquels l'app doit pouvoir écrire
        $projectDir = $this->getParameter('kernel.project_dir');
        $dossiers = [
            'uploads' => $projectDir.'/public/uploads',
            'logs' => $this->getParameter('kernel.logs_dir'), // var/log (Monolog)
        ];
        foreach ($dossiers as $nom => $chemin) {
            $checks['filesystem_'.$nom] = [
                'status' => is_dir($chemin) && is_writable($chemin) ? 'ok' : 'error',
            ];
        }

        // L'API est saine seulement si toutes les vérifications sont OK
        $healthy = !in_array('error', array_column($checks, 'status'), true);

        return $this->json([
            'success' => $healthy,
            'status' => $healthy ? 'healthy' : 'unhealthy',
            'timestamp' => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'checks' => $checks,
        ], $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE);
    }

}