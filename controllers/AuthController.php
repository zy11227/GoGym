<?php
//Author : Chin Sze Ching
require_once '../models/User.php';

class AuthController {
    
    public function handleRegister() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $name = $_POST['full_name'];
            $email = $_POST['email'];
            $pass = $_POST['password'];
            $plan = $_POST['plan_id'];

            if (User::create($name, $email, $pass, $plan)) {
                header("Location: login.php?registered=true");
                exit();
            }
        }
    }

    public function handleLogin() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $email = $_POST['email'];
            $password = $_POST['password'];

            $user = User::findByEmail($email);

            if ($user && password_verify($password, $user->password)) {
                session_start();
                $_SESSION['user_id'] = $user->id;
                $_SESSION['user_name'] = $user->full_name;
                header("Location: dashboard.php");
                exit();
            } else {
                return "Invalid Email or Password";
            }
        }
    }
}