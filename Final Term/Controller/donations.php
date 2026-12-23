<?php
function displayStatus($row)
{
    if (!in_array($row['status'], ['in_transit', 'completed', 'cancelled'], true)
        && strtotime($row['deadline']) <= time()) {
        return 'expired';
    }
    return $row['status'];
}

// A row lock prevents two people from taking the same donation.
function changeDonation($db, $user, $action, $change)
{
    return $db->transaction(function () use ($db, $user, $action, $change) {
        $row = $db->donationById(numberInput($_POST, "id"), true);
        if (!$row || $row["version"] !== numberInput($_POST, "version")) {
            throw new DomainException("This listing changed. Check its current status.");
        }
        if (!isset(allowedActions($row, $user)[$action])) {
            throw new DomainException("This action is unavailable for your account or this donation.");
        }
        if (in_array($action, ["request", "claim", "approve"], true)) {
            foreach (array_filter([$row["donor_id"], $row["receiver_id"]]) as $id) {
                if ($db->getUser($id)["status"] !== "approved") {
                    throw new DomainException("A participant account is inactive.");
                }
            }
        }
        $event = $change($row, $action, $user);
        $db->transition($row, $user["id"], $event);
        return ucfirst(str_replace("_", " ", $event)) . ".";
    });
}

function reopenDonation(&$row)
{
    $row["previous_receiver"] = $row["receiver_id"];
    $row["receiver_id"] = $row["delivery_address"] = $row["method"] = null;
    $row["status"] = "available";
}
