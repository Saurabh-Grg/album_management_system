<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';

function customerFields(): array
{
    return [
        'FirstName' => ['label' => 'First name', 'maxlength' => 9],
        'LastName' => ['label' => 'Last name', 'maxlength' => 12],
        'Company' => ['label' => 'Company', 'maxlength' => 48],
        'Address' => ['label' => 'Address', 'maxlength' => 40],
        'City' => ['label' => 'City', 'maxlength' => 19],
        'State' => ['label' => 'State / province', 'maxlength' => 6],
        'Country' => ['label' => 'Country', 'maxlength' => 14],
        'PostalCode' => ['label' => 'Postal code', 'maxlength' => 10],
        'Phone' => ['label' => 'Phone', 'maxlength' => 19],
        'Fax' => ['label' => 'Fax', 'maxlength' => 18],
        'Email' => ['label' => 'Email', 'maxlength' => 29, 'type' => 'email'],
    ];
}

function customerFormInput(array $source): array
{
    $values = [];

    foreach (customerFields() as $field => $definition) {
        $value = $source[$field] ?? '';
        $values[$field] = is_scalar($value) ? trim((string) $value) : '';
    }

    $supportRepId = $source['SupportRepId'] ?? '';
    $values['SupportRepId'] = is_scalar($supportRepId)
        ? trim((string) $supportRepId)
        : '';

    return $values;
}

function validateCustomerInput(PDO $pdo, array $values): array
{
    $errors = [];
    $data = [];

    foreach (customerFields() as $field => $definition) {
        $value = $values[$field] ?? '';

        if (!isWithinMaxLength($value, $definition['maxlength'])) {
            $errors[] = $definition['label'] . ' cannot exceed '
                . $definition['maxlength'] . ' characters.';
        }

        if ($field === 'Email' && $value !== ''
            && filter_var($value, FILTER_VALIDATE_EMAIL) === false
        ) {
            $errors[] = 'Enter a valid email address.';
        }

        $data[$field] = $value === '' ? null : $value;
    }

    $supportRepId = $values['SupportRepId'] ?? '';
    if ($supportRepId === '') {
        $data['SupportRepId'] = null;
    } elseif (!isPositiveInteger($supportRepId) || (int) $supportRepId > 127) {
        $errors[] = 'Select a valid support representative.';
    } else {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM employees WHERE EmployeeId = :id'
        );
        $statement->execute(['id' => (int) $supportRepId]);

        if ((int) $statement->fetchColumn() === 0) {
            $errors[] = 'The selected support representative does not exist.';
        }

        $data['SupportRepId'] = (int) $supportRepId;
    }

    return [$errors, $data];
}

function renderCustomerFields(array $values, array $supportReps): void
{
    ?>
    <div class="form-grid">
        <?php foreach (customerFields() as $field => $definition): ?>
            <div class="form-group">
                <label for="<?= e($field) ?>"><?= e($definition['label']) ?></label>
                <input
                    type="<?= e($definition['type'] ?? 'text') ?>"
                    id="<?= e($field) ?>"
                    name="<?= e($field) ?>"
                    class="form-control"
                    maxlength="<?= (int) $definition['maxlength'] ?>"
                    value="<?= e($values[$field] ?? '') ?>"
                >
            </div>
        <?php endforeach; ?>

        <div class="form-group">
            <label for="SupportRepId">Support representative</label>
            <select id="SupportRepId" name="SupportRepId" class="form-control">
                <option value="">None</option>
                <?php foreach ($supportReps as $employee): ?>
                    <option
                        value="<?= (int) $employee['EmployeeId'] ?>"
                        <?= (string) ($values['SupportRepId'] ?? '') === (string) $employee['EmployeeId'] ? 'selected' : '' ?>
                    >
                        <?= e(trim(($employee['FirstName'] ?? '') . ' ' . ($employee['LastName'] ?? ''))) ?>
                        (#<?= (int) $employee['EmployeeId'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <?php
}
