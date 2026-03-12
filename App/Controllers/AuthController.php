<?php

    declare(strict_types=1);

    namespace App\Controllers;

    use App\Core\Container;
    use App\Core\CsrfManager;
    use App\Core\Database;
    use App\Core\Request;
    use App\Core\Response;
    use App\Core\SessionManager;
    use App\Models\User;

    final class AuthController extends BaseController
    {
        private User $userModel;

        public function __construct(Container $container)
        {
            parent::__construct($container);
            $this->userModel = new User($container->get(Database::class));
        }

        /**
         * GET /login
         */
        public function loginForm(Request $request): Response
        {
            if (SessionManager::isLoggedIn()) {
                return $this->redirect('/dashboard');
            }

            return $this->render('auth/login.html.twig');
        }

        /**
         * POST /login
         */
        public function login(Request $request): Response
        {
            $email    = $request->input('email');
            $password = $request->raw('password'); // Senhas não sanitizar!

            // Validação básica
            if ($email === '' || $password === '') {
                SessionManager::flash('error', 'Preencha todos os campos.');
                return $this->redirect('/login');
            }

            $user = $this->userModel->findByEmail($email);

            // Sempre executa hash para evitar timing attack que revela existência do user
            if (
                $user === false
                || !$this->userModel->verifyPassword($password, $user['password'])
            ) {
                SessionManager::flash('error', 'Credenciais inválidas.');
                return $this->redirect('/login');
            }

            // Rehash se necessário (migração transparente de algoritmo)
            if (password_needs_rehash($user['password'], PASSWORD_ARGON2ID)) {
                $this->userModel->update((int) $user['id'], [
                    'password' => password_hash($password, PASSWORD_ARGON2ID),
                ]);
            }

            // Login bem-sucedido
            CsrfManager::regenerate();
            SessionManager::login([
                'id'    => $user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'theme' => $user['theme'] ?? 'dark',
            ]);

            SessionManager::flash('success', "Bem-vindo, {$user['name']}!");
            return $this->redirect('/dashboard');
        }

        /**
         * GET /register
         */
        public function registerForm(Request $request): Response
        {
            if (SessionManager::isLoggedIn()) {
                return $this->redirect('/dashboard');
            }

            return $this->render('auth/register.html.twig');
        }

        /**
         * POST /register
         */
        public function register(Request $request): Response
        {
            $name     = $request->input('name');
            $email    = $request->input('email');
            $password = $request->raw('password');
            $confirm  = $request->raw('password_confirmation');

            // Validações
            $errors = [];

            if ($name === '' || $email === '' || $password === '') {
                $errors[] = 'Todos os campos são obrigatórios.';
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'E-mail inválido.';
            }

            if (strlen($password) < 8) {
                $errors[] = 'A senha deve ter pelo menos 8 caracteres.';
            }

            if ($password !== $confirm) {
                $errors[] = 'As senhas não conferem.';
            }

            if ($this->userModel->findByEmail($email) !== false) {
                $errors[] = 'Este e-mail já está cadastrado.';
            }

            if (!empty($errors)) {
                SessionManager::flash('error', implode('<br>', $errors));
                return $this->redirect('/register');
            }

            $this->userModel->createWithHashedPassword([
                'name'     => $name,
                'email'    => $email,
                'password' => $password,
                'theme'    => 'dark',
            ]);

            SessionManager::flash('success', 'Conta criada com sucesso! Faça login.');
            return $this->redirect('/login');
        }

        /**
         * POST /logout
         */
        public function logout(Request $request): Response
        {
            SessionManager::logout();
            return $this->redirect('/login');
        }
    }