<?php

declare(strict_types=1);

namespace App\Entity;

use MarkupCarve\SymfonyCarve\Validator\ValidCarve;
use Symfony\Component\Form\Util\StringUtil;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Plain (non-persisted) object used by the live-editor form demo.
 */
class Article
{
    #[Assert\NotBlank]
    private string $title = '';

    #[Assert\NotBlank(normalizer: [StringUtil::class, 'trim'])]
    #[ValidCarve(strict: true, lint: true, maxLength: 5000)]
    private string $body = '';

    #[ValidCarve(preset: 'comment', maxLength: 500)]
    private ?string $comment = null;

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): void
    {
        $this->comment = $comment;
    }
}
