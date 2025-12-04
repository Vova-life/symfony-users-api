<?php

namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Core\User\InMemoryUser;

class ApiKeyAuthenticator extends AbstractAuthenticator
{
    public function __construct(private EntityManagerInterface $em) {}

    public function supports(Request $request): ?bool
    {
        // Спрацьовує тільки якщо є заголовок Authorization
        return $request->headers->has('Authorization');
    }

    public function authenticate(Request $request): Passport
    {
        $apiToken = str_replace('Bearer ', '', $request->headers->get('Authorization'));

        if (null === $apiToken) {
            throw new AuthenticationException('No API token provided');
        }

        // ХАРДКОД ДЛЯ ROOT (за завданням)
        if ($apiToken === 'root-secret-key') {
            return new SelfValidatingPassport(new UserBadge('root', function() {
                return new InMemoryUser('root', null, ['ROLE_ROOT']);
            }));
        }

        // Пошук звичайного юзера в базі
        return new SelfValidatingPassport(new UserBadge($apiToken, function ($token) {
            $user = $this->em->getRepository(User::class)->findOneBy(['apiToken' => $token]);
            if (!$user) {
                throw new AuthenticationException('Invalid Token');
            }
            return $user;
        }));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null; // Успіх, йдемо далі
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new JsonResponse(['error' => 'Authentication Failed'], Response::HTTP_UNAUTHORIZED);
    }
}