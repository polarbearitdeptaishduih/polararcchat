<?php
session_start();
include 'db.php';
if(isset($_GET['logout']) && $_GET['logout']=='true'){ session_destroy(); header("Location:index.php?logged_out=1"); exit; }
if(isset($_POST['login'])){
    $username=$_POST['username'];
    $password=hash('sha256',$_POST['password']);
    $stmt=$conn->prepare("SELECT * FROM users WHERE username=? AND password=?");
    $stmt->bind_param("ss",$username,$password);
    $stmt->execute();
    $res=$stmt->get_result();
    if($res->num_rows>0){ $_SESSION['user']=$res->fetch_assoc(); header("Location:index.php"); exit; } else $error="Invalid username or password";
}
if(!isset($_SESSION['user'])):
?>
<!DOCTYPE html>
<html>
<head><title>Arctic Chat Login</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="login-container">
<h2>Arctic Chat Login</h2>
<?php if(isset($error)) echo "<p class='error'>$error</p>"; ?>
<?php if(isset($_GET['logged_out'])) echo "<p style='color:green;'>Logged out successfully!</p>"; ?>
<form method="post">
<input type="text" name="username" placeholder="Username" required><br>
<input type="password" name="password" placeholder="Password" required><br>
<button type="submit" name="login">Login</button>

   <!-- Place your message here -->
    <p class="login-message">Welcome! Please log in with the credentials emailed to you. If you are having troubles logging in please call our I.T Department at +1 (825) 375-0066</p>
    <p class="login-message">(Please wait until the automated prompt is finished in order to select IT Help Desk when calling us)</p>
</form>
</div>
</body>
<footer class="chat-footer">
    <p>© 2025 Arctic Chat (A project by The Polar Bear FM Department of Information Technology) All rights reserved. | For help with using this app please call: +1 (825) 375-0066</p>
</footer>
</html>
<?php exit; endif; ?>

<!DOCTYPE html>
<html>
<head>
<title>Arctic Chat</title>
<link rel="stylesheet" href="style.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
</head>
<body>
<div class="chat-container">
<div class="chat-header">
<h2>Welcome, <?php echo htmlspecialchars($_SESSION['user']['username']); ?></h2>
<div class="header-buttons">
<a href="index.php?logout=true">Logout</a>
<a href="private.php">Private Chats</a>
</div>
</div>

<div class="chat-messages" id="chatMessages"></div>

<div class="chat-input">
<input type="text" id="messageInput" placeholder="Type a message..." autocomplete="off">
<button id="sendBtn">Send</button>
</div>
</div>

<!-- Notification sound -->
<audio id="notifSound" src="notification.wav" preload="auto"></audio>

<script>
let userId=<?php echo $_SESSION['user']['id']; ?>;
let lastGlobalPrivateMsgId=0;
const notificationSound=document.getElementById('notifSound');
let canPlaySound=false;

// Enable sound after first user interaction
$(document).one('click keypress',()=>{ canPlaySound=true; });

// Main chat
function loadMessages(){
    $.get('chat_action.php',{action:'fetch',type:'main'},function(data){
        try{
            let res=(typeof data==='object')?data:JSON.parse(data);
            $('#chatMessages').html(res.html);
            $('#chatMessages').scrollTop($('#chatMessages')[0].scrollHeight);
        } catch(e){ console.error("JSON Error:",data); }
    });
}
setInterval(loadMessages,1000);
loadMessages();

function sendMessage(){
    let msg=$('#messageInput').val().trim();
    if(msg=='') return;
    $.post('chat_action.php',{action:'send',type:'main',message:msg},function(){ 
        $('#messageInput').val('');
        loadMessages();
    });
}
$('#sendBtn').click(sendMessage);
$('#messageInput').keypress(function(e){ if(e.which==13) sendMessage(); });

// Delete messages
$(document).on('click','.deleteMsg',function(){
    let id=$(this).data('id');
    $.post('chat_action.php',{action:'delete',id:id},function(){ loadMessages(); });
});

// Global private message notification
function checkGlobalPrivateMessages(){
    $.get('chat_action.php',{action:'fetch',type:'private',to:0},function(data){
        try{
            let res=(typeof data==='object')?data:JSON.parse(data);
            let messages=$('<div>').html(res.html).find('.message');
            if(messages.length){
                let newestId=parseInt(messages.last().data('msgid'));
                if(lastGlobalPrivateMsgId && newestId>lastGlobalPrivateMsgId){
                    let senderName=messages.last().find('strong').text();
                    if(senderName!=='<?php echo addslashes($_SESSION['user']['username']); ?>'){
                        showGlobalNotification(senderName);
                    }
                }
                lastGlobalPrivateMsgId=newestId;
            }
        } catch(e){ console.error("JSON Error:",data); }
    });
}
setInterval(checkGlobalPrivateMessages,1000);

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