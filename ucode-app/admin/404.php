<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>404 - Page Not Found</title>

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:Arial,Helvetica,sans-serif;
}

body{
    background:#f5f7fb;
    display:flex;
    justify-content:center;
    align-items:center;
    height:100vh;
}

.container{
    text-align:center;
    background:#fff;
    padding:50px;
    border-radius:12px;
    box-shadow:0 10px 25px rgba(0,0,0,.08);
    max-width:600px;
    width:90%;
}

h1{
    font-size:120px;
    color:#e74c3c;
    margin-bottom:10px;
}

h2{
    color:#333;
    margin-bottom:15px;
}

p{
    color:#666;
    margin-bottom:30px;
    line-height:1.6;
}

a{
    display:inline-block;
    padding:12px 30px;
    background:#007bff;
    color:#fff;
    text-decoration:none;
    border-radius:5px;
    transition:.3s;
}

a:hover{
    background:#0056b3;
}
</style>

</head>
<body>

<div class="container">
    <h1>404</h1>

    <h2>Oops! Page Not Found</h2> 

    <a href="/">Go to Homepage</a>
</div>

</body>
</html>