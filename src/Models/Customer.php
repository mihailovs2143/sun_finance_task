<?php

declare(strict_types=1);

namespace App\Models;

class Customer
{
    private ?string $id;
    private string $firstname;
    private string $lastname;
    private string $ssn;
    private ?string $email;
    private ?string $phone;

    public function __construct(
        string $firstname,
        string $lastname,
        string $ssn,
        ?string $email = null,
        ?string $phone = null,
        ?string $id = null
    ) {
        $this->id = $id;
        $this->firstname = $firstname;
        $this->lastname = $lastname;
        $this->ssn = $ssn;
        $this->email = $email;
        $this->phone = $phone;
    }

    public function getId(): ?string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getFirstname(): string
    {
        return $this->firstname;
    }

    public function getLastname(): string
    {
        return $this->lastname;
    }

    public function getFullName(): string
    {
        return $this->firstname . ' ' . $this->lastname;
    }

    public function getSsn(): string
    {
        return $this->ssn;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function hasEmail(): bool
    {
        return $this->email !== null && $this->email !== '';
    }

    public function hasPhone(): bool
    {
        return $this->phone !== null && $this->phone !== '';
    }

    /**
     * @param array<string, mixed> $data
     * @return self
     */
    public static function fromArray(array $data): self
    {
        return new self(
            $data['firstname'] ?? '',
            $data['lastname'] ?? '',
            $data['ssn'] ?? '',
            $data['email'] ?? null,
            $data['phone'] ?? null,
            $data['id'] ?? null
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'ssn' => $this->ssn,
            'email' => $this->email,
            'phone' => $this->phone,
        ];
    }
}
