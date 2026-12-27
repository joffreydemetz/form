<?php

declare(strict_types=1);

namespace JDZ\Form\Filter;

use JDZ\Form\Contract\FieldInterface;
use JDZ\Form\Filter\StringFilter;
use JDZ\Form\FormData;

/**
 * A list value (checkbox values, or a comma-separated string): each member is
 * cleaned as a string, empty members are dropped, the result is a list.
 *
 * @author Joffrey Demetz <joffrey.demetz@gmail.com>
 */
class ArrayFilter extends StringFilter
{
    public protected(set) string $name = 'array';

    /**
     * The whole value is the list: Filter::execute() would clean member by member,
     * and each member would be split into a list again.
     */
    public function execute(FieldInterface $field, FormData $data): void
    {
        $value = $this->clean($data->get($field->getName()));

        $field->setValue($value);
        $data->set($field->getName(), $value);
    }

    /**
     * A list of non-empty strings: a non-list value is split on commas, each member
     * is cleaned like a string, nested lists and empty members are dropped.
     * null and '' give [].
     *
     * @param mixed $value
     *
     * @return list<string>
     */
    protected function clean(mixed $value): mixed
    {
        if (null === $value || '' === $value) {
            return [];
        }

        if (!is_array($value)) {
            $value = explode(',', (string) $value);
        }

        $list = [];
        foreach ($value as $member) {
            if (is_array($member)) {
                continue;
            }

            $member = parent::clean((string) $member);
            if ('' !== $member) {
                $list[] = $member;
            }
        }

        return $list;
    }
}
