<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="shortcut icon" href="img/logo.png" type="image/x-icon">
    <link rel="stylesheet" href="style/Index.css">
    <title>Register New Admin</title>
</head>
<body>
    <?php
        include "config/database.php";
        $errors = [];

        function validate($condition, $message, &$errors, $key) {
            if ($condition) {
                $errors[$key] = $message;
            }
        }

        if (isset($_POST['register'])) {
            $fullname = $_POST['fullname'];
            $user = $_POST['username'];
            $email = $_POST['email'];
            $password = $_POST['password'];
            $confirmPassword = $_POST['confirm'];

            validate(empty($fullname), "Full Name is required.", $errors, 'fullname');
            validate(empty($user), "Username is required.", $errors, 'username');
            validate(empty($email), "Email is required.", $errors, 'email');
            validate(!filter_var($email, FILTER_VALIDATE_EMAIL), "Invalid email format.", $errors, 'email');
            validate(empty($password), "Password is required.", $errors, 'password');
            validate(strlen($password) < 8, "Password must be at least 8 characters long.", $errors, 'password');
            validate($password !== $confirmPassword, "Passwords do not match.", $errors, 'confirmPassword');

            if (empty($errors)) {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

                $check_query = "SELECT * FROM admin WHERE Username = ? OR Email = ?";
                $stmt_check = mysqli_prepare($connection, $check_query);
                mysqli_stmt_bind_param($stmt_check, "ss", $user, $email);
                mysqli_stmt_execute($stmt_check);
                $result_check = mysqli_stmt_get_result($stmt_check);

                if (mysqli_num_rows($result_check) > 0) {
                    echo "<script>alert('Username or email already exists.');</script>";
                } else {
                    $insert = "INSERT INTO admin (FullName, Username, Email, Password) VALUES (?, ?, ?, ?)";
                    $ins = mysqli_prepare($connection, $insert);
                    mysqli_stmt_bind_param($ins, "ssss", $fullname, $user, $email, $hashedPassword);
                    if (mysqli_stmt_execute($ins)) {
                        header("Location: Index.php");
                        exit;
                    } 
                    mysqli_stmt_close($ins);
                }
                mysqli_stmt_close($stmt_check);
            }
        }
    ?>
    <main>
        <div class="container">
            <div class="back">
                <a href="Index.php"><i class="fas fa-times"></i></a>
            </div>
            <div class="logo">     
                <img src="img/logo.png" alt="logo" style="width:80px;">
                <h2>Register New Admin</h2>
            </div>
            <form action="" method="post">
                <div class="input-group">
                    <label for="fullname">Full Name</label>
                    <div class="input">
                        <input type="text" name="fullname" value="<?php echo isset($fullname) ? $fullname : ''; ?>">
                    </div>
                    <?php if (isset($errors['fullname'])): ?>
                        <p class="error"><?php echo $errors['fullname']; ?></p>
                    <?php endif; ?>
                </div>

                <div class="input-group" style="display:flex; gap:10px;">
                   <div>
                        <label for="username">Username</label>
                        <div class="input">
                            <input type="text" name="username" value="<?php echo isset($user) ? $user : ''; ?>">
                        </div>
                        <?php if (isset($errors['username'])): ?>
                            <p class="error"><?php echo $errors['username']; ?></p>
                        <?php endif; ?>
                   </div>

                    <div>   
                        <label for="email">Email</label>
                        <div class="input">
                            <input type="email" name="email" value="<?php echo isset($email) ? $email : ''; ?>">
                        </div>
                        <?php if (isset($errors['email'])): ?>
                            <p class="error"><?php echo $errors['email']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="input-group" style="display:flex; gap:10px;">
                   <div>
                        <label for="password">Password</label>
                        <div class="input">
                            <input type="password" name="password" value="<?php echo isset($password) ? $password : ''; ?>">
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <p class="error"><?php echo $errors['password']; ?></p>
                        <?php endif; ?>
                   </div>

                    <div>
                        <label for="confirm">Confirm Password</label>
                        <div class="input">
                            <input type="password" name="confirm" value="<?php echo isset($confirmPassword) ? $confirmPassword : ''; ?>">
                        </div>
                        <?php if (isset($errors['confirmPassword'])): ?>
                            <p class="error"><?php echo $errors['confirmPassword']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="btn">
                    <div>
                        <button name="register" type="submit" style="background-color:#31b25e;">Register</button>
                    </div>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
