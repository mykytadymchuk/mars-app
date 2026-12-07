<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
$viewer = requireAppPermission($usersCollection, $employeesCollection, 'viewOrders');
require_once __DIR__ . '/services/orderFunctions.php';
use MongoDB\BSON\ObjectId;

$employeeId = (string) ($_GET['employeeId'] ?? '');
try { $employee = $employeesCollection->findOne(['_id' => new ObjectId($employeeId)]); } catch (Throwable $e) { header('Location: employees.php'); exit; }
if (!$employee) { header('Location: employees.php'); exit; }
$employeeName = trim((string) ($employee['Прізвище'] ?? '') . ' ' . (string) ($employee['Ім\'я'] ?? ''));
$employeeUsername = (string) ($employee['Логін'] ?? '');
$employeeUser = $usersCollection->findOne(['Працівник ID' => $employee['_id']]);
if (!$employeeUser && $employeeUsername !== '') {
    $employeeUser = $usersCollection->findOne(['Логін' => $employeeUsername]);
}

require_once __DIR__ . '/services/dateRange.php';
require_once __DIR__ . '/views/orderHistory.php';

$dateRange = DateRange::fromQuery($_GET);
$orders = [];
if ($employeeUser) {
    $userId = $employeeUser['_id'];
    $filter = [
        'createdDate' => $dateRange->bounds(),
        '$or' => [['createdBy.userId' => $userId], ['assignedDesignerId' => $userId], ['history.userId' => $userId]]
    ];
    $orders = array_values(array_filter(
        $ordersCollection->find($filter + orderVisibilityFilter($viewer), ['sort' => ['createdAt' => -1]])->toArray(),
        static fn ($order): bool => orderCanView($order, $viewer)
    ));
}
$title = 'Замовлення працівника';
$emptyMessage = $employeeUser
    ? 'Замовлень працівника за цей період не знайдено.'
    : 'Для працівника не знайдено обліковий запис.';
if (($_GET['report'] ?? null) === 'pdf') {
    require_once __DIR__ . '/services/pdfReport.php';
    $dates = $dateRange->dates();
    downloadPdfReport(
        'employeeOrders-' . $dates['start'] . '_' . $dates['end'] . '.pdf',
        $title,
        $employeeName,
        $dateRange->start,
        $dateRange->end,
        ['Дата', '№ замовлення', 'Клієнт', 'Статус', 'Позиції'],
        orderReportRows($orders),
        $emptyMessage
    );
}

renderOrderHistory($title, $employeeName, $dateRange, 'employeeOrders.php', ['employeeId' => $employeeId], $orders, $emptyMessage);
