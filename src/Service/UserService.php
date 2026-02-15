<?php

namespace App\Service;

use App\DTO\UserDTO;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class UserService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator
    ) {
    }

    public function create(UserDTO $userDTO): User
    {
        $errors = $this->validator->validate($userDTO);
        if (count($errors) > 0) {
            throw new \InvalidArgumentException('Validation failed: ' . (string) $errors);
        }

        $existingUser = $this->userRepository->findOneBy(['email' => $userDTO->email]);
        if ($existingUser) {
            throw new \RuntimeException('User with this email already exists');
        }

        $user = new User();
        $user->setEmail($userDTO->email);
        $user->setFirstName($userDTO->firstName);
        $user->setLastName($userDTO->lastName);
        $user->setRoles($userDTO->roles);

        $hashedPassword = $this->passwordHasher->hashPassword($user, $userDTO->password);
        $user->setPassword($hashedPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function update(User $user, UserDTO $userDTO): User
    {
        $errors = $this->validator->validate($userDTO);
        if (count($errors) > 0) {
            throw new \InvalidArgumentException('Validation failed: ' . (string) $errors);
        }

        // Vérifier l'unicité de l'email s'il a changé
        if ($userDTO->email !== $user->getEmail()) {
            $existingUser = $this->userRepository->findOneBy(['email' => $userDTO->email]);
            if ($existingUser) {
                throw new \RuntimeException('User with this email already exists');
            }
            $user->setEmail($userDTO->email);
        }

        $user->setFirstName($userDTO->firstName);
        $user->setLastName($userDTO->lastName);
        $user->setRoles($userDTO->roles);

        if ($userDTO->password) {
            $hashedPassword = $this->passwordHasher->hashPassword($user, $userDTO->password);
            $user->setPassword($hashedPassword);
        }

        $this->entityManager->flush();

        return $user;
    }

    public function delete(User $user): void
    {
        $this->entityManager->remove($user);
        $this->entityManager->flush();
    }

    public function findAllPaginated(int $page = 1, int $limit = 10): array
    {
        return $this->userRepository->findAllPaginated($page, $limit);
    }

    public function countAll(): int
    {
        return $this->userRepository->countAll();
    }

    public function serialize(User $user): array
    {
        return [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'firstName' => $user->getFirstName(),
            'lastName' => $user->getLastName(),
            'fullName' => $user->getFullName(),
            'roles' => $user->getRoles(),
            'createdAt' => $user->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $user->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}

