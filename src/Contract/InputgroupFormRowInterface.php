<?php

declare(strict_types=1);

namespace JDZ\Form\Contract;

use JDZ\Form\FormButton;
use JDZ\Renderer\Span;

/**
 * A row of several parts rendered as one group: fields, text spans and buttons
 * (an amount and its currency, a search input and its button).
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
interface InputgroupFormRowInterface
{
    /**
     * Adds a part under a key: the given uid, else the part's name. A part of an
     * existing key replaces it.
     */
    public function addPart(Span|FormButton|FieldInterface $part, ?string $uid = null): static;

    /**
     * The part stored under that key.
     *
     * @throws \RuntimeException when there is no such part
     */
    public function getPart(string $uid): Span|FormButton|FieldInterface;

    /**
     * Whether a part is stored under that key.
     */
    public function hasPart(string $uid): bool;
}
