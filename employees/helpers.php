<?php

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';

function employeeFields(): array
{
    return [
        'LastName' => ['label' => 'Last name', 'maxlength' => 8],
        'FirstName' => ['label' => 'First name', 'maxlength' => 8],
        'Title' => ['label' => 'Title', 'maxlength' => 19],
        'Address' => ['label' => 'Address', 'maxlength' => 27],
        'City' => ['label' => 'City', 'maxlength' => 10],
        'State' => ['label' => 'State / province', 'maxlength' => 2],
        'Country' => ['label' => 'Country', 'maxlength' => 6],
        'PostalCode' => ['label' => 'Postal code', 'maxlength' => 7],
        'Phone' => ['label' => 'Phone', 'maxlength' => 17],
        'Fax' => ['label' => 'Fax', 'maxlength' => 17],
        'Email' => ['label' => 'Email', 'maxlength' => 24, 'type' => 'email'],
    ];
}

function employeeStoredFields(): array
{
    return [
        'BirthDate' => ['label' => 'Birth date'],
        'HireDate' => ['label' => 'Hire date'],
    ];
}

function employeeAllFields(): array
{
    return employeeFields() + employeeStoredFields();
}

function employeeFormInput(array $source): array
{
    $values = [];
    foreach (employeeFields() as $field => $definition) {
        $value = $source[$field] ?? '';
        $values[$field] = is_scalar($value) ? trim((string) $value) : '';
    }

    $reportsTo = $source['ReportsTo'] ?? '';
    $values['ReportsTo'] = is_scalar($reportsTo) ? trim((string) $reportsTo) : '';

    return $values;
}

function validateEmployeeInput(PDO $pdo, array $values, ?int $employeeId = null): array
{
    $errors = [];
    $data = [];

    foreach (employeeFields() as $field => $definition) {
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

    $reportsTo = $values['ReportsTo'] ?? '';
    if ($reportsTo === '') {
        $data['ReportsTo'] = null;
    } elseif (!isPositiveInteger($reportsTo) || (int) $reportsTo > 9) {
        $errors[] = 'Select a valid manager. ReportsTo can store only a one-digit employee ID.';
    } elseif ($employeeId !== null && (int) $reportsTo === $employeeId) {
        $errors[] = 'An employee cannot report to themselves.';
    } else {
        $statement = $pdo->prepare(
            'SELECT COUNT(*) FROM employees WHERE EmployeeId = :id'
        );
        $statement->execute(['id' => (int) $reportsTo]);
        if ((int) $statement->fetchColumn() === 0) {
            $errors[] = 'The selected manager does not exist.';
        }
        $data['ReportsTo'] = (string) (int) $reportsTo;
    }

    return [$errors, $data];
}

function renderEmployeeFields(array $values, array $managers): void
{
    ?>
    <div class="form-grid">
        <?php foreach (employeeFields() as $field => $definition): ?>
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
            <label for="ReportsTo">Manager</label>
            <select id="ReportsTo" name="ReportsTo" class="form-control">
                <option value="">None</option>
                <?php foreach ($managers as $manager): ?>
                    <option
                        value="<?= (int) $manager['EmployeeId'] ?>"
                        <?= (string) ($values['ReportsTo'] ?? '') === (string) $manager['EmployeeId'] ? 'selected' : '' ?>
                    >
                        <?= e(trim(($manager['FirstName'] ?? '') . ' ' . ($manager['LastName'] ?? ''))) ?>
                        (#<?= (int) $manager['EmployeeId'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="hint">The schema stores ReportsTo in VARCHAR(1), so only employee IDs 1–9 can be assigned.</p>
        </div>
    </div>
    <?php
}
