<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserController extends AbstractController
{
    #[Route('/v1/api/users', name: 'api_users', methods: ['GET', 'POST', 'PUT', 'DELETE'])]
    public function index(
        Request $request,
        EntityManagerInterface $em,
        ValidatorInterface $validator
    ): JsonResponse
    {
        // 1. Отримуємо користувача з токена
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        if (!$currentUser) {
            return $this->json(['error' => 'Unauthorized'], 401);
        }

        $method = $request->getMethod();
        $isRoot = in_array('ROLE_ROOT', $currentUser->getRoles());

        // --- GET (Отримання) ---
        if ($method === 'GET') {
            $id = $request->query->get('id');
            if (!$id) return $this->json(['error' => 'Missing id'], 400);

            $targetUser = $em->getRepository(User::class)->find($id);
            if (!$targetUser) return $this->json(['error' => 'User not found'], 404);

            // Правило: User бачить тільки себе, Root - кого завгодно
            if (!$isRoot && $targetUser->getId() !== $currentUser->getId()) {
                return $this->json(['error' => 'Access denied'], 403);
            }

            return $this->json([
                'login' => $targetUser->getLogin(),
                'pass' => $targetUser->getPass(),
                'phone' => $targetUser->getPhone()
            ]);
        }

        // --- POST (Створення) ---
        if ($method === 'POST') {
            // Правило: Створювати може тільки Root
            if (!$isRoot) {
                return $this->json(['error' => 'Access denied. Only root can create users'], 403);
            }

            $data = json_decode($request->getContent(), true);

            $newUser = new User();
            $newUser->setLogin($data['login'] ?? '');
            $newUser->setPass($data['pass'] ?? '');
            $newUser->setPhone($data['phone'] ?? '');

            // Генеруємо токен для нового юзера (щоб ми могли під ним зайти)
            $newUser->setApiToken(bin2hex(random_bytes(16)));
            $newUser->setRoles(['ROLE_USER']);

            // Валідація (довжина 8 символів тощо)
            $errors = $validator->validate($newUser);
            if (count($errors) > 0) {
                return $this->json(['error' => (string) $errors], 400);
            }

            try {
                $em->persist($newUser);
                $em->flush();
            } catch (\Exception $e) {
                return $this->json(['error' => 'Database error (duplicate login/pass?)'], 400);
            }

            return $this->json([
                'id' => $newUser->getId(),
                'login' => $newUser->getLogin(),
                'pass' => $newUser->getPass(),
                'phone' => $newUser->getPhone()
            ]);
        }

        // --- PUT (Оновлення) ---
        if ($method === 'PUT') {
            $data = json_decode($request->getContent(), true);
            $id = $data['id'] ?? null;

            if (!$id) return $this->json(['error' => 'Missing id'], 400);

            $targetUser = $em->getRepository(User::class)->find($id);
            if (!$targetUser) return $this->json(['error' => 'User not found'], 404);

            // Правило: User редагує тільки себе
            if (!$isRoot && $targetUser->getId() !== $currentUser->getId()) {
                return $this->json(['error' => 'Access denied'], 403);
            }

            if (isset($data['login'])) $targetUser->setLogin($data['login']);
            if (isset($data['pass'])) $targetUser->setPass($data['pass']);
            if (isset($data['phone'])) $targetUser->setPhone($data['phone']);

            $errors = $validator->validate($targetUser);
            if (count($errors) > 0) {
                return $this->json(['error' => (string) $errors], 400);
            }

            try {
                $em->flush();
            } catch (\Exception $e) {
                return $this->json(['error' => 'Database error'], 400);
            }

            return $this->json(['id' => $targetUser->getId()]);
        }

        // --- DELETE (Видалення) ---
        if ($method === 'DELETE') {
            $data = json_decode($request->getContent(), true);
            // ID може бути в body або в query
            $id = $data['id'] ?? $request->query->get('id');

            if (!$id) return $this->json(['error' => 'Missing id'], 400);

            // Правило: User видаляти не може, тільки Root
            if (!$isRoot) {
                return $this->json(['error' => 'Access denied. Only root can delete.'], 403);
            }

            $targetUser = $em->getRepository(User::class)->find($id);
            if ($targetUser) {
                $em->remove($targetUser);
                $em->flush();
            }

            return $this->json([]); // Пустий JSON у відповідь
        }

        return $this->json(['error' => 'Method not allowed'], 405);
    }
}
