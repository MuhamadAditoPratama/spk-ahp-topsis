<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <title>SPK AHP-TOPSIS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        /* Background Gradient */
        body {
            background: linear-gradient(135deg, #4caf50, #1e7e34);
            /* Menggunakan warna hijau khas Android */
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            font-family: 'Roboto', sans-serif;
            /* Font Android */
        }

        /* Login container styling */
        .login-container {
            background: #ffffff;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.2);
            width: 100%;
            max-width: 380px;
            transition: transform 0.3s ease-in-out;
        }

        /* Hover effect for the login box */
        .login-container:hover {
            transform: scale(1.05);
        }

        /* Input focus effect */
        .form-control:focus {
            box-shadow: none;
            border-color: #28a745;
            /* Hijau terang saat fokus, menunjukkan kompatibilitas dengan tema Android */
        }

        /* Header */
        .login-container h1 {
            font-size: 2rem;
            color: #4caf50;
            /* Hijau untuk memberi kesan Android */
            text-align: center;
            font-weight: bold;
        }

        .login-container h4 {
            font-size: 1.2rem;
            color: #555;
            text-align: center;
            margin-bottom: 20px;
        }

        /* Button styling */
        .btn-primary {
            background-color: #28a745;
            border-color: #28a745;
            font-weight: bold;
        }

        .btn-primary:hover {
            background-color: #218838;
            border-color: #1e7e34;
        }

        /* Footer with small font and link */
        .footer-text {
            text-align: center;
            font-size: 0.9rem;
            color: #555;
        }

        .footer-text a {
            color: #1e7e34;
            text-decoration: none;
        }

        .footer-text a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="login-container">
                    <h1>SPK AHP-TOPSIS</h1>
                    <h4>Silakan Masuk</h4>
                    <?php if ($_POST) include 'aksi.php'; ?>
                    <form action="?act=login" method="post">
                        <div class="mb-3">
                            <label for="user" class="form-label">Username</label>
                            <input type="text" class="form-control" id="user" name="user" placeholder="Masukkan username" autofocus autocomplete="off" required>
                        </div>
                        <div class="mb-3">
                            <label for="pass" class="form-label">Password</label>
                            <input type="password" class="form-control" id="pass" name="pass" placeholder="Masukkan password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Masuk</button>
                    </form>
                    <br>
                    <div class="footer-text">
                        Repost By : <a href="http://www.youtube.com/@muhamadaditopratama9700">Muhamad Adito Pratama</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>