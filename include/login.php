<section class="card h-100" id="prisijungimas">
    <div class="card-body p-4">
        <h2 class="h4 mb-3">Prisijungimas</h2>
        <form action="/login" method="post">
            <input type="hidden" name="token" value="<?= h($_SESSION['paskyros_token']) ?>">
            <div class="mb-3">
                <label for="user" class="form-label">Naudotojo vardas</label>
                <input class="form-control" id="user" name="user" autocomplete="username" maxlength="30"
                       value="<?= h($_SESSION['prisijungimo_vardas'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label for="pass" class="form-label">Slaptažodis</label>
                <input class="form-control" id="pass" name="pass" type="password" autocomplete="current-password" required>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-success" type="submit">Prisijungti</button>
                <?php if ($uregister !== 'admin'): ?>
                    <a class="btn btn-outline-success" href="/register">Registruotis</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>
<?php unset($_SESSION['prisijungimo_vardas']); ?>
