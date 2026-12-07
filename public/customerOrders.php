<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) { header('Location: login.php'); exit; }
require_once __DIR__ . '/../services/databaseConnect.php';
require_once __DIR__ . '/services/accessFunctions.php';
$viewer = requireAppPermission($usersCollection, $employeesCollection, 'viewOrders');
require_once __DIR__ . '/services/orderFunctions.php';
use MongoDB\BSON\ObjectId;

$customerId = (string) ($_GET['customerId'] ?? '');
try { $customerObjectId = new ObjectId($customerId); } catch (Throwable $e) { header('Location: customers.php'); exit; }
$customer = $customersCollection->findOne(['_id' => $customerObjectId]);
if (!$customer) { header('Location: customers.php'); exit; }
$customerName = orderCustomerName($customer);

require_once __DIR__ . '/services/dateRange.php';
require_once __DIR__ . '/views/orderHistory.php';

$dateRange = DateRange::fromQuery($_GET);
$filter = ['customerId' => $customerObjectId, 'createdDate' => $dateRange->bounds()];
$orders = array_values(array_filter(
    $ordersCollection->find($filter + orderVisibilityFilter($viewer), ['sort' => ['createdAt' => -1]])->toArray(),
    static fn ($order): bool => orderCanView($order, $viewer)
));
$title = 'Замовлення клієнта';
$emptyMessage = 'Замовлень клієнта за цей період не знайдено.';
if (($_GET['report'] ?? null) === 'pdf') {
    require_once __DIR__ . '/services/pdfReport.php';
    $dates = $dateRange->dates();
    downloadPdfReport(
        'customerOrders-' . $dates['start'] . '_' . $dates['end'] . '.pdf',
        $title,
        $customerName,
        $dateRange->start,
        $dateRange->end,
        ['Дата', '№ замовлення', 'Клієнт', 'Статус', 'Позиції'],
        orderReportRows($orders, $customerName),
        $emptyMessage
    );
}

renderOrderHistory($title, $customerName, $dateRange, 'customerOrders.php', ['customerId' => $customerId], $orders, $emptyMessage, $customerName);
