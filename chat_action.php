<?php
session_start();
include 'db.php';
if(!isset($_SESSION['user'])) exit;
$user=$_SESSION['user'];

header('Content-Type: application/json; charset=utf-8');
error_reporting(0);

$roleEmoji = [
    'DJ'=>'🎧',
    'Radio Station'=>'📻',
    'Community Moderator'=>'🛡️'
];

$action = $_REQUEST['action'] ?? '';
$type = $_REQUEST['type'] ?? '';
$message = trim($_POST['message'] ?? '');
$to = intval($_POST['to'] ?? $_GET['to'] ?? 0);

// Check if username exists (for private chat)
if($action=='check_user'){
    $stmt=$conn->prepare("SELECT id FROM users WHERE username=?");
    $stmt->bind_param("s", $_GET['username']);
    $stmt->execute();
    $res=$stmt->get_result();
    echo json_encode(['exists'=>$res->num_rows>0,'id'=>$res->num_rows>0?$res->fetch_assoc()['id']:0]);
    exit;
}

// Send message
if($action=='send' && $message != ''){
    if($type=='main'){
        $stmt=$conn->prepare("INSERT INTO chats (sender_id,message) VALUES (?,?)");
        $stmt->bind_param("is",$user['id'],$message);
        $stmt->execute();
    } elseif($type=='private' && $to>0){
        $stmt=$conn->prepare("INSERT INTO private_chats (sender_id,receiver_id,message) VALUES (?,?,?)");
        $stmt->bind_param("iis",$user['id'],$to,$message);
        $stmt->execute();
    }
    echo json_encode(['success'=>true]);
    exit;
}

// Delete message
if($action=='delete'){
    if(in_array($user['role'],['DJ','Radio Station','Community Moderator'])){
        $id = intval($_POST['id']);
        $stmt=$conn->prepare("DELETE FROM chats WHERE id=?"); $stmt->bind_param("i",$id); $stmt->execute();
        $stmt=$conn->prepare("DELETE FROM private_chats WHERE id=?"); $stmt->bind_param("i",$id); $stmt->execute();
    }
    echo json_encode(['success'=>true]);
    exit;
}

// Fetch messages
$html='';
if($action=='fetch'){
    if($type=='main'){
        $res=$conn->query("SELECT c.id,c.message,u.username,u.role
            FROM chats c
            JOIN users u ON c.sender_id=u.id
            ORDER BY c.id ASC");
        while($row=$res->fetch_assoc()){
            $emoji = $roleEmoji[$row['role']] ?? '';
            $roleTag=$row['role']!='User'? "<span class='role'>$emoji {$row['role']}</span>":'';
            $deleteBtn=in_array($user['role'],['DJ','Radio Station','Community Moderator']) ? "<button class='deleteMsg' data-id='{$row['id']}'>✖</button>":'';
            $html.="<div class='message' data-msgid='{$row['id']}'>🐻 <strong>{$row['username']}</strong>$roleTag: ".htmlspecialchars($row['message'])." $deleteBtn</div>";
        }
    } elseif($type=='private'){
        if($to>0){
            $res=$conn->query("SELECT p.id,p.message,u.username,u.role
                FROM private_chats p
                JOIN users u ON p.sender_id=u.id
                WHERE (sender_id={$user['id']} AND receiver_id={$to}) OR (sender_id={$to} AND receiver_id={$user['id']})
                ORDER BY p.id ASC");
        } else {
            // global fetch for notifications
            $res=$conn->query("SELECT p.id,p.message,u.username,u.role
                FROM private_chats p
                JOIN users u ON p.sender_id=u.id
                WHERE receiver_id={$user['id']}
                ORDER BY p.id ASC");
        }
        while($row=$res->fetch_assoc()){
            $emoji = $roleEmoji[$row['role']] ?? '';
            $roleTag=$row['role']!='User'? "<span class='role'>$emoji {$row['role']}</span>":'';
            $deleteBtn=in_array($user['role'],['DJ','Radio Station','Community Moderator']) ? "<button class='deleteMsg' data-id='{$row['id']}'>✖</button>":'';
            $html.="<div class='message' data-msgid='{$row['id']}'>🐻 <strong>{$row['username']}</strong>$roleTag: ".htmlspecialchars($row['message'])." $deleteBtn</div>";
        }
    }
    echo json_encode(['html'=>$html]);
    exit;
}