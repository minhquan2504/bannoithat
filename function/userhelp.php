<?php
session_start();

include('../admin/config/dbcon.php');

function redirect($url, $message)
{
    $_SESSION['message'] = $message;
    header('Location:' . $url);
    exit(0);
}
use PHPMailer\PHPMailer\PHPMailer;

function send_message($name, $recipientEmail, $message){

    $body = "
    <h2>Chào bạn $name !</h2>
    <h3>Cảm ơn về những đóng góp và góp ý từ $name .</h3>
    <h4>$message</h4>
        ";
$subject = 'Phản hồi từ NoiThatAuCo';

require_once "../PHPMailer/PHPMailer.php";
require_once "../PHPMailer/SMTP.php";
require_once "../PHPMailer/Exception.php";
$mail = new PHPMailer();
$mail->CharSet = 'UTF-8';
$mail->isSMTP();
$mail->Host = "smtp.gmail.com"; // smtp address of your email
$mail->SMTPAuth = true;
$mail->Username = 'cuongchi0704@gmail.com';
$mail->Password = 'noxo kfkc ihba tdoj';
$mail->Port = 587; // port
$mail->SMTPSecure = "tls"; // tls or ssl
$mail->smtpConnect([
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true
    ]
]);

$mail->isHTML(true);
$mail->setFrom('cuongchi0704@gmail.com', 'NoiThatAuCo');
$mail->addAddress($recipientEmail); // enter email address whom you want to send
$mail->Subject = ("$subject");
$mail->Body = $body;
$mail->send();

}

if (isset($_POST['helper'])) {
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $phone = mysqli_real_escape_string($con, $_POST['phone']);
    $message = mysqli_real_escape_string($con, $_POST['message']);

    // Thực hiện truy vấn để chèn dữ liệu vào CSDL
    $sql = "INSERT INTO helpper (name, email, phone, message) VALUES ('$name', '$email', '$phone', '$message')";
    
    $query_sql_run = mysqli_query($con, $sql);

    if ($query_sql_run) {
        header('Location: ../index.php');
        $_SESSION['message'] = "Đã gửi hỗ trợ thành công!";
        exit();
    } else {
        echo "Lỗi khi thực hiện truy vấn: " . mysqli_error($con);
    }
}

if (isset($_POST['repply_message'])) {

    $id = mysqli_real_escape_string($con, $_POST['id']);
    $name = mysqli_real_escape_string($con, $_POST['name']);
    $email = mysqli_real_escape_string($con, $_POST['email']);
    $message = mysqli_real_escape_string($con, $_POST['repply']);

    $sql = "UPDATE helpper SET status = 1 WHERE id = '$id' ";
    $query_sql_run = mysqli_query($con, $sql);

    if($query_sql_run){
        send_message($name,$email,$message);
        $_SESSION["message"] = "Bạn đã gửi phản hồi thành công đến $email $name $message";
        header("Location:../admin/message.php");
        exit(0);
    }else{
        $_SESSION["message"] = "Phản hồi không thành công đến $email ";
        header("Location:../message.php");
        exit(0);
    }

}

if (isset($_POST['add-feedback'])) {
    // Kết nối cơ sở dữ liệu (giả sử biến $con đã được tạo trước đó)
    $id_product = $_POST['id_product'];
    $id_user = $_POST['id_user'] ?? 1;
    $name = trim($_POST['name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $rating = $_POST['rating'];
    $note = trim($_POST['note']);
    $status = 1;

    // Xử lý upload ảnh (nếu có)
    $image = isset($_FILES['image']['name']) ? $_FILES['image']['name'] : null;
    $imagePath = null;
    if ($image) {
        $path = "../uploads";
        if (!is_dir($path)) {
            mkdir($path, 0777, true); // Tạo thư mục nếu chưa tồn tại
        }
        $image_ext = pathinfo($image, PATHINFO_EXTENSION);
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array(strtolower($image_ext), $allowed_ext)) {
            $_SESSION['message'] = "Định dạng ảnh không hợp lệ. Chỉ cho phép JPG, JPEG, PNG, GIF.";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }

        $filename = time() . '.' . $image_ext;
        $imagePath = $path.'/'. $filename;
        $imagePaths = "./uploads/". $filename;
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $imagePath)) {
            $_SESSION['message'] = "Không thể tải ảnh lên. Vui lòng thử lại.";
            header("Location: " . $_SERVER['HTTP_REFERER']);
            exit();
        }
    }

    // Kiểm tra các trường bắt buộc
    if (!$id_product || !$name || !$phone || !$email || !$rating || !$note) {
        $_SESSION['message'] = "Vui lòng nhập đầy đủ thông tin bắt buộc.";
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['message'] = "Email không hợp lệ.";
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }

    if (!is_numeric($rating) || $rating < 1 || $rating > 5) {
        $_SESSION['message'] = "Đánh giá phải là số từ 1 đến 5.";
        header("Location: " . $_SERVER['HTTP_REFERER']);
        exit();
    }

    // Kiểm tra id_user
    $stmt = $con->prepare("SELECT COUNT(*) as count FROM users WHERE id_user = ?");
    $stmt->bind_param("i", $id_user);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    if ($row['count'] == 0) {
        $id_user = 1;
    }

    // Thêm đánh giá
    $stmt = $con->prepare("INSERT INTO feedback (id_user, id_product, name, phone, email, rating, note, image, status) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("iissssssi", $id_user, $id_product, $name, $phone, $email, $rating, $note, $imagePaths, $status);

    if ($stmt->execute()) {
        $_SESSION['message'] = "Đánh giá sản phẩm thành công!";
    } else {
        $_SESSION['message'] = "Đã xảy ra lỗi, vui lòng thử lại sau!";
    }

    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}


?>
