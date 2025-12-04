<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
// ВИМОГА ЗАВДАННЯ: Унікальний складовий індекс на login та pass
#[ORM\UniqueConstraint(name: 'unique_login_pass', columns: ['login', 'pass'])]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8)]
    #[Assert\Length(max: 8, maxMessage: "Логін не більше 8 символів")]
    #[Assert\NotBlank]
    private ?string $login = null;

    #[ORM\Column(length: 8)]
    #[Assert\Length(max: 8, maxMessage: "Телефон не більше 8 символів")]
    #[Assert\NotBlank]
    private ?string $phone = null;

    #[ORM\Column(length: 8)]
    #[Assert\Length(max: 8, maxMessage: "Пароль не більше 8 символів")]
    #[Assert\NotBlank]
    private ?string $pass = null;

    // Тип поля в БД - JSON, тип у PHP - array
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(length: 64, nullable: true)]
    private ?string $apiToken = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLogin(): ?string
    {
        return $this->login;
    }

    public function setLogin(string $login): static
    {
        $this->login = $login;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getPass(): ?string
    {
        return $this->pass;
    }

    public function setPass(string $pass): static
    {
        $this->pass = $pass;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // Кожен користувач має мати мінімум роль ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    // ОСЬ ТУТ БУЛА ПОМИЛКА: тепер тут array
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    public function getApiToken(): ?string
    {
        return $this->apiToken;
    }

    public function setApiToken(?string $apiToken): static
    {
        $this->apiToken = $apiToken;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // Якщо ви зберігаєте тимчасові, чутливі дані на користувачеві, очистіть їх тут
    }

    /**
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->login;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->pass;
    }
}