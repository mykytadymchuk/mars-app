<?php

function appRole($user): string
{
    return match ($user['Роль'] ?? '') {
        'Адміністратор', 'адміністратор' => 'admin',
        'Менеджер', 'менеджер' => 'manager',
        'Бухгалтер', 'бухгалтер' => 'accountant',
        'Дизайнер', 'дизайнер' => 'designer',
        'Друкар', 'друкар' => 'printer',
        'Працівник постобробки', 'працівник постобробки' => 'postworker',
        default => '',
    };
}

function appCan($user, string $permission): bool
{
    $role = appRole($user);
    return match ($permission) {
        'signIn', 'changePassword', 'viewMaterials', 'chat', 'files' => $role !== '',
        'changeUsername', 'manageEmployees' => $role === 'admin',
        'viewOrders' => in_array($role, ['admin', 'manager', 'designer', 'printer', 'postworker'], true),
        'manageOrders' => $role === 'manager',
        'designOrders' => $role === 'designer',
        'printOrders' => $role === 'printer',
        'postprocessOrders' => $role === 'postworker',
        'manageCustomers', 'manageOrderServices' => in_array($role, ['admin', 'manager'], true),
        'manageSuppliers', 'manageIncomes' => in_array($role, ['admin', 'accountant'], true),
        'manageMaterials' => in_array($role, ['admin', 'accountant', 'printer', 'postworker'], true),
        'viewStock' => in_array($role, ['admin', 'manager', 'accountant', 'printer', 'postworker'], true),
        default => false,
    };
}

function activeUserAccount($user, $employeesCollection)
{
    $employee = isset($user['Працівник ID'])
        ? $employeesCollection->findOne(['_id' => $user['Працівник ID']])
        : null;
    $employee ??= $employeesCollection->findOne(['Логін' => $user['Логін']]);

    if (($employee['Статус'] ?? '') === 'Звільнено') return null;
    if (isset($employee['Роль'])) $user['Роль'] = $employee['Роль'];
    return appCan($user, 'signIn') ? $user : null;
}

function signedInUser($usersCollection, $employeesCollection)
{
    if (($_SESSION['logged_in'] ?? false) !== true || !is_string($_SESSION['username'] ?? null)) return null;

    $user = $usersCollection->findOne(['Логін' => $_SESSION['username']]);
    if (!$user) return null;

    $userId = (string) $user['_id'];
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] !== $userId) return null;

    $user = activeUserAccount($user, $employeesCollection);
    if (!$user) return null;

    $_SESSION['user_id'] = $userId;
    return $user;
}

function requireAppPermission($usersCollection, $employeesCollection, string $permission, string $loginPath = 'login.php')
{
    $user = signedInUser($usersCollection, $employeesCollection);
    if (!$user) {
        session_destroy();
        header('Location: ' . $loginPath);
        exit;
    }

    if (!appCan($user, $permission)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        exit('У вас немає доступу до цієї дії.');
    }
    return $user;
}
