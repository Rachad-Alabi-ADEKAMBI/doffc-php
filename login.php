<?php
session_start();

// s'il n'y a pas de session, rediriger vers login.php
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>DOFFC - Connexion</title>

    <link rel="icon" href="favicon.ico" type="image/x-icon" />
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />

    <!-- Vue 3 CDN -->
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>

    <!-- Axios CDN -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
</head>

<body>
    <div id="app">
        <div class="login-wrapper">
            <div class="login-card">

                <div class="logo">
                    <img src="https://doffc.xo.je/public/images/logo.png/public/images/logo.png" alt="DOFFC Logo" />
                </div>

                <h2>Connexion</h2>

                <form @submit.prevent="login">
                    <label>Nom d'utilisateur ou email</label>
                    <input type="text" v-model="identifier" required />

                    <label>Mot de passe</label>
                    <div class="password-wrapper">
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            v-model="password"
                            required />
                        <span @click="showPassword = !showPassword">
                            {{ showPassword ? "🙈" : "👁️" }}
                        </span>
                    </div>

                    <button type="submit" :disabled="loading">
                        {{ loading ? "Connexion..." : "Se connecter" }}
                    </button>
                </form>

                <p v-if="message" :style="{ color: isError ? 'red' : 'green' }">
                    {{ message }}
                </p>

            </div>
        </div>
    </div>

    <script>
        axios.defaults.baseURL = "/api/";
        const {
            createApp
        } = Vue;

        createApp({
            data() {
                return {
                    identifier: "",
                    password: "",
                    message: "",
                    isError: false,
                    loading: false,
                    showPassword: false,
                };
            },
            methods: {
                async login() {
                    this.message = "";
                    this.isError = false;
                    this.loading = true;

                    const endpoint = "login.php";
                    const payload = {
                        identifier: this.identifier,
                        password: this.password,
                    };

                    // LOG base + route + requête
                    console.log("Base URL Axios :", axios.defaults.baseURL);
                    console.log("Endpoint :", endpoint);
                    console.log("Requête envoyée :", payload);

                    try {
                        const response = await axios.post(endpoint, payload);

                        // LOG réponse
                        console.log("Réponse du backend :", response.data);

                        if (response.data.success) {
                            this.message = response.data.message;
                            window.location.href = "index.php";
                        } else {
                            this.isError = true;
                            this.message = response.data.error;
                        }
                    } catch (e) {
                        console.error("Erreur Axios :", e);
                        this.isError = true;
                        this.message = "Erreur serveur";
                    } finally {
                        this.loading = false;
                    }
                }


            }
        }).mount("#app");
    </script>


    <style scoped>
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1d5ba1, #0a305a);
        }

        .login-card {
            background: white;
            width: 100%;
            max-width: 380px;
            margin: 0 16px;
            /* 👈 essentiel pour mobile */
            padding: 24px;
            border-radius: 10px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        .logo {
            display: flex;
            justify-content: center;
            margin-bottom: 10px;
        }

        .logo img {
            width: 100%;
            max-width: 120px;
            height: auto;
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #333;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        label {
            font-weight: 500;
        }

        input {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #2c67aa;
        }

        .password-wrapper {
            position: relative;
        }

        .toggle-eye {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            user-select: none;
        }

        button {
            margin-top: 10px;
            padding: 12px;
            background: #073b77;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }

        button:hover:not(:disabled) {
            background: #105091;
        }

        button:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        p {
            margin-top: 15px;
            padding: 10px;
            text-align: center;
            border-radius: 6px;
        }

        .error {
            background: #fee;
            color: #c33;
        }

        .success {
            background: #efe;
            color: #2a7;
        }

        @media (max-width: 480px) {
            h2 {
                font-size: 20px;
            }

            input {
                font-size: 15px;
            }

            button {
                font-size: 15px;
            }
        }
    </style>

</body>

</html>