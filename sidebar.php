 <!-- Menu latéral -->
 <aside :class="['sidebar', { 'sidebar-open': sidebarOpen }]">
     <div class="sidebar-header">
         <h1 class="sidebar-title">DOFFC</h1>
         <button class="close-btn" @click="toggleSidebar">✕</button>
     </div>

     <nav class="sidebar-nav">
         <a href="index.php" class="nav-item active">
             <span class="nav-icon">📝</span>
             <span>Dépenses</span>
         </a>
         <a href="sales.php" class="nav-item">
             <span class="nav-icon">💰</span>
             <span>Ventes</span>
         </a>


         <a href="api/logout.php" class="nav-item">
             <span class="nav-icon"> Déconnexion </span>
         </a>
     </nav>

     <div class="sidebar-footer">
         <p class="company-name">DOFFOU CORPORATE</p>
         <p class="company-info">IFU: 0214578952</p>
     </div>
 </aside>

 <!-- Overlay pour mobile -->
 <div
     v-if="sidebarOpen"
     class="sidebar-overlay"
     @click="toggleSidebar">
 </div>