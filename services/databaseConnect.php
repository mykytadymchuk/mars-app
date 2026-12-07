<?php

require_once __DIR__ . '/../vendor/autoload.php';

use MongoDB\Client;

$client = new MongoDB\Client("mongodb://mongodb:27017");

$db = $client->selectDatabase("mars");

$usersCollection = $db->selectCollection("users");
$suppliersCollection = $db->selectCollection("suppliers");
$materialsCollection = $db->selectCollection("materials");
$ordersCollection = $db->selectCollection("orders");
$filesCollection = $db->selectCollection("files");
$incomesCollection = $db->selectCollection("incomes");
$employeesCollection = $db->selectCollection("employees");
$rolesCollection = $db->selectCollection("roles");
$customersCollection = $db->selectCollection("customers");
$stockCollection = $db->selectCollection("stock");
$chatsCollection = $db->selectCollection("chats");

$legacyPostworkerRole = 'Макетник';
$postworkerRole = 'Працівник постобробки';
if ($rolesCollection->findOne(['Назва' => $legacyPostworkerRole])) {
    if ($rolesCollection->findOne(['Назва' => $postworkerRole])) {
        $rolesCollection->deleteMany(['Назва' => $legacyPostworkerRole]);
    } else {
        $rolesCollection->updateMany(['Назва' => $legacyPostworkerRole], ['$set' => ['Назва' => $postworkerRole]]);
    }
    $usersCollection->updateMany(['Роль' => $legacyPostworkerRole], ['$set' => ['Роль' => $postworkerRole]]);
    $usersCollection->updateMany(['Роль' => 'макетник'], ['$set' => ['Роль' => $postworkerRole]]);
    $employeesCollection->updateMany(['Роль' => $legacyPostworkerRole], ['$set' => ['Роль' => $postworkerRole]]);
    $employeesCollection->updateMany(['Роль' => 'макетник'], ['$set' => ['Роль' => $postworkerRole]]);
    $ordersCollection->updateMany(
        ['history.role' => $legacyPostworkerRole],
        ['$set' => ['history.$[entry].role' => $postworkerRole]],
        ['arrayFilters' => [['entry.role' => $legacyPostworkerRole]]]
    );

    $oldPostworkerChat = $chatsCollection->findOne(['key' => 'role:' . $legacyPostworkerRole]);
    if ($oldPostworkerChat) {
        $newPostworkerChat = $chatsCollection->findOne(['key' => 'role:' . $postworkerRole]);
        if (!$newPostworkerChat) {
            $chatsCollection->updateOne(['_id' => $oldPostworkerChat['_id']], ['$set' => [
                'key' => 'role:' . $postworkerRole,
                'role' => $postworkerRole,
                'name' => 'Чат ролі "' . $postworkerRole . '"'
            ]]);
        } else {
            $oldMessages = $oldPostworkerChat['messages'] ?? [];
            $newMessages = $newPostworkerChat['messages'] ?? [];
            if (!is_array($oldMessages)) $oldMessages = iterator_to_array($oldMessages, false);
            if (!is_array($newMessages)) $newMessages = iterator_to_array($newMessages, false);
            $mergedMessages = array_merge($oldMessages, $newMessages);
            usort($mergedMessages, static function ($left, $right): int {
                $leftTime = ($left['sentAt'] ?? null) instanceof MongoDB\BSON\UTCDateTime ? $left['sentAt']->toDateTime()->getTimestamp() : 0;
                $rightTime = ($right['sentAt'] ?? null) instanceof MongoDB\BSON\UTCDateTime ? $right['sentAt']->toDateTime()->getTimestamp() : 0;
                return $leftTime <=> $rightTime;
            });
            $oldUnread = $oldPostworkerChat['unreadCounts'] ?? [];
            $newUnread = $newPostworkerChat['unreadCounts'] ?? [];
            $mergedUnread = [];
            foreach ([$oldUnread, $newUnread] as $counts) {
                if (!is_array($counts)) $counts = iterator_to_array($counts);
                foreach ($counts as $recipientId => $count) $mergedUnread[$recipientId] = ($mergedUnread[$recipientId] ?? 0) + (int) $count;
            }
            $chatsCollection->updateOne(['_id' => $newPostworkerChat['_id']], ['$set' => ['messages' => $mergedMessages, 'unreadCounts' => $mergedUnread]]);
            $chatsCollection->deleteOne(['_id' => $oldPostworkerChat['_id']]);
        }
    }
}
