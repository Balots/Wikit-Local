<?php
header("Content-type: text/css; charset: UTF-8");
include('../../../inc/includes.php');
$config = new PluginWikitConfig();
$config->getFromDB(1);
$top = $config->fields['top'];
$bottom = $config->fields['bottom'];
$left = $config->fields['left'];
$right = $config->fields['right'];
?>

.webchat__btn {
    top: <?php echo $top; ?>%;
    bottom: <?php echo $bottom; ?>%;
    left: <?php echo $left; ?>%;
    right: <?php echo $right; ?>%;
}
.chat-header-btn {
    background: none;
    border: none;
    color: white;
    cursor: pointer;
    padding: 5px 8px;
    border-radius: 4px;
    font-size: 16px;
    transition: background 0.2s;
}

.chat-header-btn:hover {
    background: rgba(255,255,255,0.2);
}

#localgpt-messages::-webkit-scrollbar {
    width: 8px;
}

#localgpt-messages::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

#localgpt-messages::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

#localgpt-messages::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

.message {
    animation: messageAppear 0.3s ease-out;
}

@keyframes messageAppear {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

