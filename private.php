<?php
session_start();
include 'db.php';
if(!isset($_SESSION['user'])){ header("Location:index.php"); exit; }
$user=$_SESSION['user'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Private Chats - Arctic Chat</title>
<link rel="stylesheet" href="style.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
</head>
<body>
<div class="chat-container">
<div class="chat-header">
<h2>Private Chats</h2>
<div class="header-buttons">
<a href="index.php">Main Chat</a>
<a href="index.php?logout=true">Logout</a>
</div>
</div>

<div style="padding:10px;">
<input type="text" id="searchUser" placeholder="Type a username to start chat" style="width:70%;padding:8px;border-radius:8px;border:1px solid #ccc;">
<button id="startPrivateBtn" style="padding:8px 12px;border:none;background:#00cfff;color:#fff;border-radius:8px;cursor:pointer;">Start Chat</button>
</div>

<div class="chat-messages" id="privateMessages" style="height:350px;"></div>

<div class="chat-input">
<input type="text" id="privateInput" placeholder="Type a message..." autocomplete="off">
<button id="sendPrivateBtn">Send</button>
</div>
</div>

<!-- Notification sound -->
<audio id="notifSound" src="notification.wav" preload="auto"></audio>

<script>
let privateTo=0;
let lastPrivateMsgId=0;
const notificationSound=document.getElementById('notifSound');
let canPlaySound=false;

// Enable sound after first interaction
$(document).one('click keypress',()=>{ canPlaySound=true; });

// Start private chat
$('#startPrivateBtn').click(function(){
    let username=$('#searchUser').val().trim();
    if(username=='') return;
    $.get('chat_action.php',{action:'check_user',username:username},function(res){
        if(res.exists){
            privateTo=res.id;
            $('#privateMessages').html('');
            lastPrivateMsgId=0;
            alert('Private chat started with '+username);
        } else alert('User not found!');
    },'json');
});

// Load private messages
function loadPrivate(){
    if(privateTo==0) return;
    $.get('chat_action.php',{action:'fetch',type:'private',to:privateTo},function(data){
        try{
            let res=(typeof data==='object')?data:JSON.parse(data);
            $('#privateMessages').html(res.html);
            $('#privateMessages').scrollTop($('#privateMessages')[0].scrollHeight);

            let messages=$('#privateMessages .message');
            if(messages.length){
                let newestId=parseInt(messages.last().data('msgid'));
                if(lastPrivateMsgId && newestId>lastPrivateMsgId){
                    let senderName=messages.last().find('strong').text();
                    if(senderName!='<?php echo addslashes($user['username']); ?>'){
                        showGlobalNotification(senderName);
                    }
                }
                lastPrivateMsgId=newestId;
            }
        } catch(e){ console.error(e); }
    });
}
setInterval(loadPrivate,1000);

// Send private message
$('#sendPrivateBtn').click(function(){
    let msg=$('#privateInput').val().trim();
    if(msg=='' || privateTo==0) return;
    $.post('chat_action.php',{action:'send',type:'private',to:privateTo,message:msg},function(){
        $('#privateInput').val('');
        loadPrivate();
    });
});
$('#privateInput').keypress(function(e){ if(e.which==13) $('#sendPrivateBtn').click(); });

// Delete messages
$(document).on('click','.deleteMsg',function(){
    let id=$(this).data('id');
    $.post('chat_action.php',{action:'delete',id:id},function(){ loadPrivate(); });
});

// Notification popup with sound
function showGlobalNotification(sender){
    if(canPlaySound){
        notificationSound.currentTime=0;
        notificationSound.play().catch(err=>console.log(err));
    }
    let notif=$('<div class="pm-notification">').text("🐻 📩 New private message from "+sender);
    $('body').append(notif);
    setTimeout(()=>{ notif.remove(); },5000);
}
</script>
<footer class="chat-footer">
    <p>© 2025 Arctic Chat (A project by The Polar Bear FM Department of Information Technology) All rights reserved. | For help with using this app please call: +1 (825) 375-0066</p>
</footer>
</body>
</html>