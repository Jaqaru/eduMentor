<?php if (!empty($usuarioActual)): ?>
    <footer class="footer footer-app">
      <span>&copy; 2026 EduMentor · Grupo 03, Aplicaciones Distribuidas I · Universidad Nacional del Santa</span>
      <a href="index.php">Ir a la página de inicio</a>
    </footer>
  </div><!-- /.app-main -->
</div><!-- /.app -->
<?php else: ?>
<footer class="footer">
  <div class="footer-inner">
    <a class="logo" href="index.php" aria-label="EduMentor, ir al inicio">
      <img src="img/logo.svg" alt="" width="30" height="30"><span class="logo-txt"><span>edu</span><b>Mentor</b></span>
    </a>
    <p>&copy; 2026 Grupo 03, Aplicaciones Distribuidas I. Escuela Profesional de Ingeniería de Sistemas e Informática, Universidad Nacional del Santa.</p>
    <nav class="footer-links" aria-label="Enlaces del pie">
      <a href="index.php#como-funciona">Cómo funciona</a>
      <a href="index.php#nosotros">Quiénes somos</a>
      <a href="login.php">Ingresar</a>
    </nav>
  </div>
</footer>
<?php endif; ?>
<script src="js/main.js?v=4.0"></script>
</body>
</html>
