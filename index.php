<?php
session_start();

// s'il n'y a pas de session, rediriger vers login.php
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DOFFC - Dépenses</title>
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <!-- Axios CDN -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <!-- JSZip CDN -->
    <script src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"></script>
</head>

<body>
    <div class="app" id="app">
        <div class="app-container">
            <?php include 'sidebar.php'; ?>

            <!-- Contenu principal -->
            <div v-if="message" class="message no-print">{{ message }}</div>
            <main class="main-content">
                <!-- Header avec burger menu -->
                <header class="page-header no-print">
                    <button class="burger-btn" @click="toggleSidebar">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                    <h2 class="page-title">Gestion des Dépenses</h2>
                </header>

                <!-- Section filtres responsive -->
                <div class="filters-section no-print" id="filters-section">
                    <!-- Filtre de recherche visible toujours -->
                    <div class="search-filter-wrapper">
                        <input
                            type="text"
                            v-model="filters.search"
                            class="search-input"
                            placeholder="🔍 Rechercher une dépense..." />
                        <button
                            class="toggle-filters-btn"
                            @click="showMoreFilters = !showMoreFilters"
                            :class="{ active: showMoreFilters }"
                            title="Afficher/Masquer les filtres">
                            ⚙️
                        </button>
                    </div>

                    <!-- Autres filtres (masqués en mobile) -->
                    <div
                        v-show="!isMobile || showMoreFilters"
                        class="filters-grid"
                        :class="{ expanded: showMoreFilters || !isMobile }">
                        <div class="filter-item">
                            <label>Catégorie</label>
                            <select v-model="filters.category">
                                <option value="">Toutes les catégories</option>
                                <option v-for="(label, id) in categories" :key="id" :value="id">
                                    {{ label }}
                                </option>
                            </select>
                        </div>

                        <div class="filter-item">
                            <label>Date de début</label>
                            <input type="date" v-model="filters.startDate" />
                        </div>

                        <div class="filter-item">
                            <label>Date de fin</label>
                            <input type="date" v-model="filters.endDate" />
                        </div>

                        <div class="filter-item">
                            <label>Grouper par</label>
                            <select v-model="filters.groupBy">
                                <option value="">Aucun groupement</option>
                                <option value="category">Catégorie</option>
                                <option value="month">Mois</option>
                                <option value="day">Jour</option>
                            </select>
                        </div>
                    </div>

                    <div
                        class="filters-actions"
                        :class="{ 'show-actions': !isMobile || showMoreFilters }">
                        <button @click="resetFilters" class="btn-secondary">
                            Réinitialiser
                        </button>
                        <button @click="printReport" class="btn-primary">
                            🖨️ Imprimer le rapport
                        </button>
                        <button @click="exportToFolders" class="btn-primary" :disabled="exporting">
                            {{ exporting ? '⏳ Génération...' : '📁 Exporter les dossiers' }}
                        </button>
                    </div>
                </div>

                <!-- Message de notification -->
                <div v-if="message" class="message no-print">{{ message }}</div>

                <!-- Statistiques -->
                <div class="stats-grid no-print">
                    <div class="stat-card">
                        <div class="stat-label">Total des dépenses</div>
                        <div class="stat-value">{{ formatCurrency(totalExpenses) }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Nombre de dépenses</div>
                        <div class="stat-value">{{ filteredExpenses.length }}</div>
                    </div>
                </div>

                <!-- Tableau des dépenses avec pagination et miniatures -->
                <div class="table-container no-print">
                    <template v-if="filters.groupBy">
                        <!-- Vue groupée -->
                        <div
                            v-for="(group, key) in paginatedGroupedExpenses"
                            :key="key"
                            class="group-section">
                            <h3 class="group-title">{{ getGroupTitle(key) }}</h3>
                            <div class="group-total">
                                Total: {{ formatCurrency(getGroupTotal(group)) }}
                            </div>

                            <div class="expenses-table-wrapper">
                                <table class="expenses-table">
                                    <thead>
                                        <tr>
                                            <th>Image</th>
                                            <th>Date</th>
                                            <th>Catégorie</th>
                                            <th>Commentaire</th>
                                            <th>Montant</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="expense in group" :key="expense.id">
                                            <td data-label="Image">
                                                <div
                                                    v-if="expense.image"
                                                    class="image-thumbnail"
                                                    @click="viewImage(expense.image)">
                                                    <img
                                                        v-if="!isPDF(expense.image)"
                                                        :src="`https://doffc.xo.je/public/images/${expense.image}`"
                                                        :alt="expense.comment" />
                                                    <div v-else class="pdf-indicator">PDF</div>
                                                </div>
                                                <div v-else class="no-image">-</div>
                                            </td>
                                            <td data-label="Date">{{ formatDate(expense.date) }}</td>
                                            <td data-label="Catégorie">
                                                <span
                                                    :class="[
                                'category-badge',
                                getCategoryClass(expense.type_id),
                                ]">
                                                    {{ categories[expense.type_id] }}
                                                </span>
                                            </td>
                                            <td data-label="Commentaire">
                                                <span class="text-truncate">{{
                                expense.comment || "-"
                            }}</span>
                                            </td>
                                            <td data-label="Montant" class="amount-cell">
                                                {{ formatCurrency(expense.amount) }}
                                            </td>
                                            <td data-label="Actions" class="actions-cell">
                                                <button
                                                    @click="editExpense(expense)"
                                                    class="btn-edit-small"
                                                    title="Modifier">
                                                    <svg
                                                        xmlns="http://www.w3.org/2000/svg"
                                                        width="16"
                                                        height="16"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round">
                                                        <path
                                                            d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                                        <path d="m15 5 4 4" />
                                                    </svg>
                                                </button>
                                                <button
                                                    @click="deleteExpense(expense.id)"
                                                    class="btn-delete-small"
                                                    title="Supprimer">
                                                    <svg
                                                        xmlns="http://www.w3.org/2000/svg"
                                                        width="16"
                                                        height="16"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="2"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round">
                                                        <path d="M3 6h18" />
                                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <!-- Vue liste standard avec tableau -->
                        <div class="expenses-table-wrapper">
                            <table class="expenses-table">
                                <thead>
                                    <tr>
                                        <th>Image</th>
                                        <th>Date</th>
                                        <th>Catégorie</th>
                                        <th>Commentaire</th>
                                        <th>Montant</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="expense in paginatedExpenses" :key="expense.id">
                                        <td data-label="Image">
                                            <div
                                                v-if="expense.image"
                                                class="image-thumbnail"
                                                @click="viewImage(expense.image)">
                                                <img
                                                    v-if="!isPDF(expense.image)"
                                                    :src="`https://doffc.xo.je/public/images/${expense.image}`"
                                                    :alt="expense.comment" />
                                                <div v-else class="pdf-indicator">PDF</div>
                                            </div>
                                            <div v-else class="no-image">-</div>
                                        </td>
                                        <td data-label="Date">{{ formatDate(expense.date) }}</td>
                                        <td data-label="Catégorie">
                                            <span
                                                :class="[
                                'category-badge',
                                getCategoryClass(expense.type_id),
                            ]">
                                                {{ categories[expense.type_id] }}
                                            </span>
                                        </td>
                                        <td data-label="Commentaire">
                                            <span class="text-truncate">{{
                            expense.comment || "-"
                            }}</span>
                                        </td>
                                        <td data-label="Montant" class="amount-cell">
                                            {{ formatCurrency(expense.amount) }}
                                        </td>
                                        <td data-label="Actions" class="actions-cell">
                                            <button
                                                @click="editExpense(expense)"
                                                class="btn-edit-small"
                                                title="Modifier">
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    width="16"
                                                    height="16"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path
                                                        d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z" />
                                                    <path d="m15 5 4 4" />
                                                </svg>
                                            </button>
                                            <button
                                                @click="deleteExpense(expense.id)"
                                                class="btn-delete-small"
                                                title="Supprimer">
                                                <svg
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    width="16"
                                                    height="16"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="2"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path d="M3 6h18" />
                                                    <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6" />
                                                    <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>

                    <div v-if="filteredExpenses.length === 0" class="empty-state">
                        <p>Aucune dépense trouvée</p>
                    </div>

                    <!-- Pagination élégante -->
                    <div v-if="totalPages > 1" class="pagination">
                        <button
                            @click="currentPage = 1"
                            :disabled="currentPage === 1"
                            class="pagination-btn">
                            ««
                        </button>
                        <button
                            @click="currentPage--"
                            :disabled="currentPage === 1"
                            class="pagination-btn">
                            ‹
                        </button>

                        <button
                            v-for="page in visiblePages"
                            :key="page"
                            @click="currentPage = page"
                            :class="['pagination-btn', { active: currentPage === page }]">
                            {{ page }}
                        </button>

                        <button
                            @click="currentPage++"
                            :disabled="currentPage === totalPages"
                            class="pagination-btn">
                            ›
                        </button>
                        <button
                            @click="currentPage = totalPages"
                            :disabled="currentPage === totalPages"
                            class="pagination-btn">
                            »»
                        </button>

                        <span class="pagination-info">
                            Page {{ currentPage }} sur {{ totalPages }} ({{
                    filteredExpenses.length
                    }}
                            dépenses)
                        </span>
                    </div>
                </div>

                <!-- Formulaire d'ajout/modification (modal) -->
                <div
                    v-if="showForm"
                    class="modal-overlay no-print"
                    @click.self="closeForm">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>
                                {{ editingExpense ? "Modifier la dépense" : "Nouvelle dépense" }}
                            </h3>
                            <button @click="closeForm" class="close-btn">✕</button>
                        </div>

                        <form @submit.prevent="saveExpense" class="expense-form">
                            <div class="form-group">
                                <label>Date</label>
                                <input type="date" v-model="form.date" required />
                            </div>

                            <div class="form-group">
                                <label>Catégorie</label>
                                <select v-model="form.type_id" required>
                                    <option v-for="(label, id) in categories" :key="id" :value="id">
                                        {{ label }}
                                    </option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Montant (FCFA)</label>
                                <input type="number" step="0.01" v-model="form.amount" required />
                            </div>

                            <div class="form-group">
                                <label>Commentaire</label>
                                <textarea v-model="form.comment" rows="3"></textarea>
                            </div>

                            <div class="form-group">
                                <label>Image justificative (ou PDF)</label>
                                <input
                                    type="file"
                                    @change="handleFileUpload"
                                    accept="image/*,.pdf" />
                            </div>

                            <div class="form-actions">
                                <button type="button" @click="closeForm" class="btn-secondary">
                                    Annuler
                                </button>
                                <button type="submit" class="btn-primary" :disabled="loading">
                                    {{ loading ? "Enregistrement..." : "Enregistrer" }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Visionneuse d'image/PDF -->
                <div
                    v-if="viewingImage"
                    class="image-viewer-overlay no-print"
                    @click="closeImageViewer">
                    <div class="image-viewer-content" @click.stop>
                        <button @click="closeImageViewer" class="close-btn-viewer">✕</button>
                        <div v-if="!isPDF(viewingImage)" class="image-container">
                            <img :src="`https://doffc.xo.je/public/images/${viewingImage}`" alt="Image en grand" />
                        </div>
                        <div v-else class="pdf-container">
                            <iframe :src="`https://doffc.xo.je/public/images/${viewingImage}`" frameborder="0"></iframe>
                            <p class="pdf-note">
                                Fichier PDF •
                                <a
                                    :href="`https://doffc.xo.je/public/images/${viewingImage}`"
                                    target="_blank"
                                    class="pdf-link">
                                    Ouvrir dans un nouvel onglet
                                </a>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Bouton flottant pour ajouter -->
                <button class="fab no-print" @click="openForm">+</button>
            </main>

            <!-- Zone d'impression optimisée -->
            <div id="print-area" class="print-area">
                <div class="print-header">
                    <h1>DOFFOU CORPORATE</h1>
                    <p>
                        <strong>IFU:</strong> 0214578952 | <strong>Tél:</strong> 0196563671
                    </p>
                    <p>Commercialisation de concassés et de sable lagunaire</p>
                    <h2>Rapport des Dépenses</h2>
                    <p><strong>Période:</strong> {{ getPrintDateRange() }}</p>
                    <p class="date-print">Généré le {{ formatDate(new Date()) }}</p>
                </div>

                <div class="print-stats">
                    <div class="print-stats-item">
                        <span class="print-stats-label">Total des dépenses</span>
                        <span class="print-stats-value">{{
                    formatCurrency(totalExpenses)
                }}</span>
                    </div>
                    <div class="print-stats-item">
                        <span class="print-stats-label">Nombre de dépenses</span>
                        <span class="print-stats-value">{{ filteredExpenses.length }}</span>
                    </div>
                </div>

                <table class="print-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Catégorie</th>
                            <th>Commentaire</th>
                            <th style="text-align: right">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="expense in filteredExpenses" :key="expense.id">
                            <td>{{ formatDate(expense.date) }}</td>
                            <td>{{ categories[expense.type_id] }}</td>
                            <td>{{ expense.comment || "-" }}</td>
                            <td style="text-align: right">
                                {{ formatCurrency(expense.amount) }}
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" style="text-align: right">
                                <strong>TOTAL GÉNÉRAL:</strong>
                            </td>
                            <td style="text-align: right">
                                <strong>{{ formatCurrency(totalExpenses) }}</strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>

                <div class="print-footer">
                    <p><strong>Merci de votre confiance</strong></p>
                    <p>Rapport généré avec l'application DOFFC</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // axios.defaults.baseURL = "https://doffc.xo.je/api/";
        axios.defaults.baseURL = "api/";
        const {
            createApp
        } = Vue;

        createApp({
            data() {
                return {
                    sidebarOpen: false,
                    showForm: false,
                    showMoreFilters: false,
                    isMobile: false,
                    loading: false,
                    exporting: false,
                    message: "",
                    editingExpense: null,
                    expenses: [],
                    currentPage: 1,
                    itemsPerPage: 20,
                    viewingImage: null,
                    categories: {
                        1: "Frais divers",
                        2: "Achats de marchandises",
                        3: "Matériel et fournitures",
                        4: "Salaire du personnel",
                        5: "Loyers et charges locatives",
                        6: "Frais de transport",
                        7: "Internet / Eau / Électricité",
                        8: "Entretien et réparations",
                        9: "Services extérieurs",
                        10: "Autres",
                    },
                    filters: {
                        search: "",
                        category: "",
                        startDate: "",
                        endDate: "",
                        groupBy: "",
                    },
                    form: {
                        date: "",
                        type_id: 1,
                        comment: "",
                        amount: "",
                        image: null,
                    },
                };
            },
            computed: {
                filteredExpenses() {
                    let filtered = [...this.expenses];

                    // Filtrer par recherche
                    if (this.filters.search) {
                        const search = this.filters.search.toLowerCase();
                        filtered = filtered.filter(
                            (e) =>
                            e.comment.toLowerCase().includes(search) ||
                            this.categories[e.type_id].toLowerCase().includes(search),
                        );
                    }

                    // Filtrer par catégorie
                    if (this.filters.category) {
                        filtered = filtered.filter((e) => e.type_id == this.filters.category);
                    }

                    // Filtrer par date de début
                    if (this.filters.startDate) {
                        filtered = filtered.filter((e) => e.date >= this.filters.startDate);
                    }

                    // Filtrer par date de fin
                    if (this.filters.endDate) {
                        filtered = filtered.filter((e) => e.date <= this.filters.endDate);
                    }

                    return filtered;
                },
                totalPages() {
                    return Math.ceil(this.filteredExpenses.length / this.itemsPerPage);
                },
                paginatedExpenses() {
                    const start = (this.currentPage - 1) * this.itemsPerPage;
                    const end = start + this.itemsPerPage;
                    return this.filteredExpenses.slice(start, end);
                },
                visiblePages() {
                    const pages = [];
                    const total = this.totalPages;
                    const current = this.currentPage;

                    if (total <= 7) {
                        for (let i = 1; i <= total; i++) {
                            pages.push(i);
                        }
                    } else {
                        if (current <= 4) {
                            for (let i = 1; i <= 5; i++) pages.push(i);
                            pages.push("...");
                            pages.push(total);
                        } else if (current >= total - 3) {
                            pages.push(1);
                            pages.push("...");
                            for (let i = total - 4; i <= total; i++) pages.push(i);
                        } else {
                            pages.push(1);
                            pages.push("...");
                            for (let i = current - 1; i <= current + 1; i++) pages.push(i);
                            pages.push("...");
                            pages.push(total);
                        }
                    }

                    return pages;
                },
                groupedExpenses() {
                    if (!this.filters.groupBy) return {};

                    const groups = {};

                    this.filteredExpenses.forEach((expense) => {
                        let key;

                        if (this.filters.groupBy === "category") {
                            key = expense.type_id;
                        } else if (this.filters.groupBy === "month") {
                            key = expense.date.substring(0, 7);
                        } else if (this.filters.groupBy === "day") {
                            key = expense.date;
                        }

                        if (!groups[key]) {
                            groups[key] = [];
                        }
                        groups[key].push(expense);
                    });

                    return groups;
                },
                paginatedGroupedExpenses() {
                    const groups = this.groupedExpenses;
                    const result = {};

                    Object.keys(groups).forEach((key) => {
                        const start = (this.currentPage - 1) * this.itemsPerPage;
                        const end = start + this.itemsPerPage;
                        result[key] = groups[key].slice(start, end);
                    });

                    return result;
                },
                totalExpenses() {
                    return this.filteredExpenses.reduce(
                        (sum, e) => sum + parseFloat(e.amount),
                        0,
                    );
                },
                averageExpense() {
                    return this.filteredExpenses.length > 0 ?
                        this.totalExpenses / this.filteredExpenses.length :
                        0;
                },
            },
            watch: {
                "filters.search"() {
                    this.currentPage = 1;
                },
                "filters.category"() {
                    this.currentPage = 1;
                },
                "filters.startDate"() {
                    this.currentPage = 1;
                },
                "filters.endDate"() {
                    this.currentPage = 1;
                },
                "filters.groupBy"() {
                    this.currentPage = 1;
                },
            },
            mounted() {
                this.loadExpenses();
                this.form.date = new Date().toISOString().split("T")[0];
                this.checkMobileView();
                window.addEventListener("resize", this.checkMobileView);
            },
            beforeUnmount() {
                window.removeEventListener("resize", this.checkMobileView);
            },
            methods: {
                checkMobileView() {
                    this.isMobile = window.innerWidth < 768;
                },
                async loadExpenses() {
                    try {
                        const endpoint = "expenses.php";

                        // LOG
                        console.log("Base URL :", axios.defaults.baseURL);
                        console.log("Endpoint :", endpoint);

                        const response = await axios.get(endpoint);

                        console.log("Réponse backend :", response.data);

                        this.expenses = response.data.data;
                    } catch (error) {
                        this.message = "Erreur lors du chargement des dépenses";
                        console.error("Erreur Axios :", error);
                    }
                },
                toggleSidebar() {
                    this.sidebarOpen = !this.sidebarOpen;
                },
                openForm() {
                    this.showForm = true;
                    this.editingExpense = null;
                    this.form = {
                        date: new Date().toISOString().split("T")[0],
                        type_id: 1,
                        comment: "",
                        amount: "",
                        image: null,
                    };
                },
                closeForm() {
                    this.showForm = false;
                    this.editingExpense = null;
                },
                editExpense(expense) {
                    this.editingExpense = expense;
                    this.form = {
                        date: expense.date,
                        type_id: expense.type_id,
                        comment: expense.comment,
                        amount: expense.amount,
                        image: null,
                    };
                    this.showForm = true;
                },
                async saveExpense() {
                    this.loading = true;

                    try {
                        // Création de FormData pour envoyer fichier + données
                        const formData = new FormData();
                        formData.append("action", this.editingExpense ? "update" : "create");
                        formData.append("type_id", this.form.type_id);
                        formData.append("date", this.form.date);
                        formData.append("comment", this.form.comment || "");
                        formData.append("amount", this.form.amount);

                        // Si image sélectionnée
                        if (this.form.image instanceof File) {
                            formData.append("image", this.form.image);
                        }

                        // Si update, ajouter l'ID
                        if (this.editingExpense) {
                            formData.append("id", this.editingExpense.id);
                        }

                        const endpoint = "expenses.php"; // juste le nom du fichier

                        // LOG de la requête
                        console.log("Base URL Axios:", axios.defaults.baseURL);
                        console.log("Endpoint:", endpoint);
                        console.log("Requête envoyée:", Array.from(formData.entries()));

                        // Envoi
                        const response = await axios.post(endpoint, formData, {
                            headers: {
                                "Content-Type": "multipart/form-data"
                            },
                        });

                        // LOG de la réponse
                        console.log("URL utilisée par Axios:", response.config.url);
                        console.log("Réponse du backend:", response.data);

                        if (response.data.success) {
                            this.message = this.editingExpense ?
                                "Dépense modifiée avec succès" :
                                "Dépense ajoutée avec succès";

                            await this.loadExpenses();
                            this.closeForm();

                            setTimeout(() => (this.message = ""), 3000);
                        } else {
                            this.message =
                                response.data.error || "Erreur lors de l'enregistrement";
                        }
                    } catch (error) {
                        console.error("Erreur Axios:", error);
                        console.log("URL en erreur:", error.config?.url);
                        this.message =
                            error.response?.data?.error || "Erreur lors de l'enregistrement";
                    } finally {
                        this.loading = false;
                    }
                },
                async deleteExpense(id) {
                    if (!confirm("Êtes-vous sûr de vouloir supprimer cette dépense ?")) return;

                    const endpoint = "expenses.php"; // juste le fichier, baseURL sera ajouté automatiquement
                    const formData = new FormData();
                    formData.append("action", "delete");
                    formData.append("id", id);

                    // LOGS
                    console.log("Base URL Axios:", axios.defaults.baseURL);
                    console.log("Endpoint:", endpoint);
                    console.log("Requête envoyée:", Array.from(formData.entries()));

                    try {
                        const response = await axios.post(endpoint, formData, {
                            headers: {
                                "Content-Type": "multipart/form-data",
                            },
                        });

                        // LOG de la réponse
                        console.log("URL utilisée par Axios:", response.config.url);
                        console.log("Réponse du backend:", response.data);

                        if (response.data.success) {
                            this.message = response.data.message || "Dépense supprimée avec succès";

                            await this.loadExpenses();

                            setTimeout(() => {
                                this.message = "";
                            }, 3000);
                        } else {
                            this.message = response.data.error || "Erreur lors de la suppression";
                        }
                    } catch (error) {
                        console.error("Erreur Axios:", error);
                        console.log("URL en erreur:", error.config?.url);
                        this.message =
                            error.response?.data?.error || "Erreur lors de la suppression";
                    }
                },
                handleFileUpload(event) {
                    this.form.image = event.target.files[0];
                },
                viewImage(image) {
                    this.viewingImage = image;
                },
                closeImageViewer() {
                    this.viewingImage = null;
                },
                isPDF(filename) {
                    return filename && filename.toLowerCase().endsWith(".pdf");
                },
                formatCurrency(amount) {
                    return new Intl.NumberFormat("fr-FR", {
                        style: "currency",
                        currency: "XOF",
                        minimumFractionDigits: 0,
                    }).format(amount);
                },
                formatDate(date) {
                    if (!date) return "-";
                    const d = new Date(date);
                    return d.toLocaleDateString("fr-FR", {
                        year: "numeric",
                        month: "long",
                        day: "numeric",
                    });
                },
                getCategoryClass(typeId) {
                    const classes = {
                        1: "cat-blue",
                        2: "cat-green",
                        3: "cat-purple",
                        4: "cat-orange",
                        5: "cat-pink",
                        6: "cat-indigo",
                        7: "cat-teal",
                        8: "cat-red",
                        9: "cat-yellow",
                        10: "cat-gray",
                    };
                    return classes[typeId] || "cat-gray";
                },
                resetFilters() {
                    this.filters = {
                        search: "",
                        category: "",
                        startDate: "",
                        endDate: "",
                        groupBy: "",
                    };
                    this.currentPage = 1;
                },
                printReport() {
                    window.print();
                },
                getPrintDateRange() {
                    if (this.filters.startDate && this.filters.endDate) {
                        return `Du ${this.formatDate(
          this.filters.startDate,
        )} au ${this.formatDate(this.filters.endDate)}`;
                    } else if (this.filters.startDate) {
                        return `À partir du ${this.formatDate(this.filters.startDate)}`;
                    } else if (this.filters.endDate) {
                        return `Jusqu'au ${this.formatDate(this.filters.endDate)}`;
                    }
                    return "Toutes les périodes";
                },
                getGroupTitle(key) {
                    if (this.filters.groupBy === "category") {
                        return this.categories[key];
                    } else if (this.filters.groupBy === "month") {
                        const [year, month] = key.split("-");
                        const date = new Date(year, month - 1);
                        return date.toLocaleDateString("fr-FR", {
                            year: "numeric",
                            month: "long",
                        });
                    } else if (this.filters.groupBy === "day") {
                        return this.formatDate(key);
                    }
                    return key;
                },
                getGroupTotal(group) {
                    return group.reduce((sum, e) => sum + parseFloat(e.amount), 0);
                },
                async exportToFolders() {
                    if (this.filteredExpenses.length === 0) {
                        this.message = "Aucune dépense à exporter.";
                        setTimeout(() => (this.message = ""), 3000);
                        return;
                    }

                    this.exporting = true;
                    try {
                        const zip = new JSZip();
                        const root = zip.folder("Depenses");

                        // Regrouper les dépenses par catégorie
                        const byCategory = {};
                        this.filteredExpenses.forEach((expense) => {
                            const catName = this.categories[expense.type_id];
                            if (!byCategory[catName]) byCategory[catName] = [];
                            byCategory[catName].push(expense);
                        });

                        // Pour chaque catégorie, créer un sous-dossier
                        for (const [catName, expenses] of Object.entries(byCategory)) {
                            const catFolder = root.folder(catName);

                            // Compter les occurrences par date pour éviter les conflits de noms
                            const dateCount = {};

                            for (const expense of expenses) {
                                // Formater la date en dd-mm-yyyy
                                const [year, month, day] = expense.date.split("-");
                                const baseName = `${day}-${month}-${year}`;

                                // Gérer les doublons de date dans la même catégorie
                                dateCount[baseName] = (dateCount[baseName] || 0) + 1;
                                const suffix = dateCount[baseName] > 1 ? `_${dateCount[baseName]}` : "";

                                if (expense.image) {
                                    try {
                                        const imageUrl = `https://doffc.xo.je/public/images/${expense.image}`;
                                        const resp = await fetch(imageUrl);
                                        const blob = await resp.blob();
                                        const ext = expense.image.split(".").pop().toLowerCase();
                                        catFolder.file(`${baseName}${suffix}.${ext}`, blob);
                                    } catch {
                                        // Si fetch échoue, créer un fichier texte
                                        const lines = [
                                            `Date : ${day}/${month}/${year}`,
                                            `Catégorie : ${catName}`,
                                            `Montant : ${expense.amount} FCFA`,
                                            `Commentaire : ${expense.comment || "-"}`,
                                        ].join("\n");
                                        catFolder.file(`${baseName}${suffix}.txt`, lines);
                                    }
                                } else {
                                    const lines = [
                                        `Date : ${day}/${month}/${year}`,
                                        `Catégorie : ${catName}`,
                                        `Montant : ${expense.amount} FCFA`,
                                        `Commentaire : ${expense.comment || "-"}`,
                                    ].join("\n");
                                    catFolder.file(`${baseName}${suffix}.txt`, lines);
                                }
                            }
                        }

                        // Générer et télécharger le ZIP
                        const content = await zip.generateAsync({ type: "blob" });
                        const url = URL.createObjectURL(content);
                        const a = document.createElement("a");
                        a.href = url;
                        a.download = "Depenses.zip";
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        URL.revokeObjectURL(url);

                        this.message = "Dossier exporté avec succès ! Extrayez Depenses.zip dans votre dossier Téléchargements.";
                        setTimeout(() => (this.message = ""), 6000);
                    } catch (e) {
                        this.message = "Erreur lors de l'export : " + e.message;
                        setTimeout(() => (this.message = ""), 4000);
                    } finally {
                        this.exporting = false;
                    }
                },
            },
        }).mount("#app");
    </script>


    <style scoped>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .app-container {
            display: flex;
            min-height: 100vh;
            background: #f8fafc;
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
            color: white;
            padding: 2rem;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            transition: transform 0.3s ease;
            z-index: 1000;
            box-shadow: 4px 0 15px rgba(0, 0, 0, 0.1);
        }

        .sidebar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
        }

        .sidebar-title {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: 2px;
        }

        .close-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.8rem;
            cursor: pointer;
            padding: 0.25rem;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 1rem 1.25rem;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-item:hover {
            background: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateX(5px);
        }

        .nav-item.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .nav-icon {
            margin-right: 1rem;
            font-size: 1.4rem;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 2rem;
            left: 2rem;
            right: 2rem;
            padding-top: 2rem;
            border-top: 1px solid rgba(255, 255, 255, 0.2);
        }

        .company-name {
            font-weight: 700;
            font-size: 0.95rem;
            margin-bottom: 0.5rem;
        }

        .company-info {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        .page-header {
            display: flex;
            align-items: center;
            margin-bottom: 2rem;
        }

        .burger-btn {
            display: none;
            flex-direction: column;
            background: none;
            border: none;
            cursor: pointer;
            padding: 0.5rem;
            margin-right: 1rem;
        }

        .burger-btn span {
            width: 25px;
            height: 3px;
            background: #1e3a8a;
            margin: 3px 0;
            border-radius: 2px;
            transition: 0.3s;
        }

        .page-title {
            font-size: 2rem;
            color: #1e3a8a;
            font-weight: 700;
        }

        /* Filters Section */
        .filters-section {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        /* Search Filter */
        .search-filter-wrapper {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            align-items: center;
        }

        .search-input {
            flex: 1;
            min-width: 0;
            padding: 0.75rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .search-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .toggle-filters-btn {
            padding: 0.75rem 1rem;
            background: #f1f5f9;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
            display: none;
        }

        .toggle-filters-btn:hover {
            background: #e2e8f0;
        }

        .toggle-filters-btn.active {
            background: #3b82f6;
            border-color: #3b82f6;
            color: white;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .filter-item label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.5rem;
        }

        .filter-item select,
        .filter-item input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .filter-item select:focus,
        .filter-item input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .filters-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn-primary,
        .btn-secondary {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.95rem;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #475569;
        }

        .btn-secondary:hover {
            background: #cbd5e1;
        }

        /* Message */
        .message {
            background: #10b981;
            color: white;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: center;
            font-weight: 500;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            border-left: 4px solid #3b82f6;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .stat-label {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1e293b;
        }

        /* Table Container */
        .table-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .expenses-table-wrapper {
            overflow-x: auto;
        }

        .expenses-table {
            width: 100%;
            border-collapse: collapse;
        }

        .expenses-table thead {
            background: #f1f5f9;
        }

        .expenses-table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #475569;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .expenses-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .expenses-table tr:hover {
            background: #f8fafc;
        }

        .text-truncate {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            display: inline-block;
        }

        .image-thumbnail {
            width: 60px;
            height: 60px;
            cursor: pointer;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }

        .image-thumbnail:hover {
            transform: scale(1.05);
        }

        .image-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .pdf-indicator {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #ef4444;
            color: white;
            font-weight: bold;
            font-size: 0.8rem;
        }

        .no-image {
            color: #94a3b8;
            font-style: italic;
        }

        .category-badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            white-space: nowrap;
        }

        .cat-blue {
            background: #dbeafe;
            color: #1e40af;
        }

        .cat-green {
            background: #d1fae5;
            color: #065f46;
        }

        .cat-purple {
            background: #e9d5ff;
            color: #6b21a8;
        }

        .cat-orange {
            background: #fed7aa;
            color: #9a3412;
        }

        .cat-pink {
            background: #fce7f3;
            color: #9f1239;
        }

        .cat-indigo {
            background: #e0e7ff;
            color: #3730a3;
        }

        .cat-teal {
            background: #ccfbf1;
            color: #115e59;
        }

        .cat-red {
            background: #fee2e2;
            color: #991b1b;
        }

        .cat-yellow {
            background: #fef3c7;
            color: #92400e;
        }

        .cat-gray {
            background: #f1f5f9;
            color: #475569;
        }

        .amount-cell {
            font-weight: 700;
            color: #1e40af;
            font-size: 1.05rem;
        }

        .actions-cell {
            display: flex;
            gap: 0.5rem;
        }

        /* Boutons d'actions avec icônes blanches */
        .btn-edit-small,
        .btn-delete-small {
            padding: 0.5rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .btn-edit-small {
            background: #3b82f6;
            color: white;
        }

        .btn-edit-small:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }

        .btn-delete-small {
            background: #ef4444;
            color: white;
        }

        .btn-delete-small:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .btn-edit-small svg,
        .btn-delete-small svg {
            stroke: white;
        }

        /* Group Section */
        .group-section {
            margin-bottom: 2rem;
            padding: 1.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
        }

        .group-title {
            font-size: 1.4rem;
            color: #1e3a8a;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }

        .group-total {
            font-size: 1.1rem;
            color: #10b981;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 1.5rem;
            flex-wrap: wrap;
        }

        .pagination-btn {
            padding: 0.5rem 0.75rem;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 600;
            color: #475569;
        }

        .pagination-btn:hover:not(:disabled) {
            border-color: #3b82f6;
            color: #3b82f6;
        }

        .pagination-btn.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .pagination-btn:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        .pagination-info {
            margin-left: 1rem;
            color: #64748b;
            font-size: 0.9rem;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #94a3b8;
            font-size: 1.1rem;
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            padding: 1rem;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            border-bottom: 2px solid #f1f5f9;
        }

        .modal-header h3 {
            font-size: 1.4rem;
            color: #1e3a8a;
            font-weight: 700;
        }

        .modal-header .close-btn {
            display: block;
            font-size: 1.8rem;
            color: #64748b;
        }

        .modal-header .close-btn:hover {
            color: #1e293b;
        }

        .expense-form {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        /* Image Viewer */
        .image-viewer-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 3000;
            padding: 2rem;
        }

        .image-viewer-content {
            position: relative;
            max-width: 90vw;
            max-height: 90vh;
            background: white;
            border-radius: 12px;
            overflow: hidden;
        }

        .close-btn-viewer {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            font-size: 1.5rem;
            cursor: pointer;
            z-index: 10;
            transition: background 0.3s;
        }

        .close-btn-viewer:hover {
            background: rgba(0, 0, 0, 0.9);
        }

        .image-container img {
            max-width: 100%;
            max-height: 85vh;
            display: block;
        }

        .pdf-container iframe {
            width: 80vw;
            height: 85vh;
            border: none;
        }

        .pdf-note {
            padding: 1rem;
            text-align: center;
            background: #f8fafc;
        }

        .pdf-link {
            color: #3b82f6;
            text-decoration: none;
            font-weight: 600;
        }

        .pdf-link:hover {
            text-decoration: underline;
        }

        /* FAB - CORRECTION ICI */
        .fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: #3b82f6;
            color: white;
            border: none;
            font-size: 2rem;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(59, 130, 246, 0.4);
            transition: all 0.3s;
            z-index: 1500;
            /* Augmenté pour rester au-dessus de l'overlay du sidebar */
        }

        .fab:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 30px rgba(59, 130, 246, 0.6);
        }

        /* Zone d'impression optimisée - masquée par défaut */
        .print-area {
            display: none;
        }

        /* Styles d'impression optimisés pour PDF */
        @media print {
            body * {
                visibility: hidden;
            }

            .no-print,
            .no-print *,
            .sidebar,
            .sidebar *,
            .sidebar-overlay,
            .modal-overlay,
            .image-viewer-overlay,
            .fab,
            .burger-btn,
            .filters-section,
            .stats-grid,
            .table-container,
            .pagination,
            .image-thumbnail,
            .image-thumbnail * {
                display: none !important;
                visibility: hidden !important;
            }

            #print-area,
            #print-area * {
                visibility: visible !important;
            }

            #print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                display: block !important;
                padding: 2rem;
                background: white;
                color: #1f2937;
            }

            /* En-tête */
            .print-header {
                text-align: center;
                margin-bottom: 2rem;
                page-break-inside: avoid;
                border-bottom: 3px solid #1e3a8a;
                padding-bottom: 1.5rem;
            }

            .print-header h1 {
                font-size: 28px;
                font-weight: 700;
                color: #1e3a8a;
                margin: 0 0 0.5rem 0;
                letter-spacing: -0.5px;
            }

            .print-header p {
                margin: 0.3rem 0;
                font-size: 12px;
                color: #6b7280;
            }

            .print-header .date-print {
                font-size: 11px;
                color: #9ca3af;
                margin-top: 0.5rem;
            }

            /* Statistiques */
            .print-stats {
                background: linear-gradient(135deg, #f0f4f8 0%, #f9fbfc 100%);
                border: 1px solid #e5e7eb;
                border-radius: 6px;
                padding: 1.5rem;
                margin-bottom: 2rem;
                page-break-inside: avoid;
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1.5rem;
            }

            .print-stats-item {
                display: flex;
                flex-direction: column;
            }

            .print-stats-label {
                font-size: 11px;
                color: #6b7280;
                font-weight: 500;
                margin-bottom: 0.3rem;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .print-stats-value {
                font-size: 18px;
                font-weight: 700;
                color: #1e3a8a;
            }

            /* Tableau d'impression */
            .print-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 2rem;
                font-size: 11px;
                background: white;
            }

            .print-table th,
            .print-table td {
                border: 1px solid #d1d5db;
                padding: 0.75rem;
                text-align: left;
            }

            .print-table th {
                background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
                color: white;
                font-weight: 600;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                text-transform: uppercase;
                font-size: 10px;
                letter-spacing: 0.5px;
            }

            .print-table tbody tr:nth-child(even) {
                background: #f9fafb;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .print-table tfoot td {
                font-weight: 600;
                background: #f3f4f6;
                color: #1e3a8a;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                border-top: 2px solid #1e3a8a;
            }

            /* Pied de page */
            .print-footer {
                text-align: center;
                margin-top: 2.5rem;
                padding-top: 1.5rem;
                border-top: 2px solid #e5e7eb;
                page-break-inside: avoid;
                font-size: 10px;
                color: #9ca3af;
            }

            .print-footer p {
                margin: 0.3rem 0;
            }
        }

        /* RESPONSIVE MOBILE */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                width: 70vw;
                max-width: 280px;
            }

            .sidebar.sidebar-open {
                transform: translateX(0);
            }

            .sidebar-overlay {
                display: block;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 999;
            }

            .main-content {
                margin-left: 0;
                padding: 1rem;
            }

            .burger-btn {
                display: flex;
            }

            .page-title {
                font-size: 1.4rem;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            /* Filters Mobile */
            .filters-section {
                padding: 1rem;
            }

            .search-filter-wrapper {
                gap: 0.5rem;
            }

            .search-input {
                font-size: 16px;
            }

            .toggle-filters-btn {
                display: block;
                padding: 0.6rem 0.8rem;
            }

            .filters-grid {
                grid-template-columns: 1fr;
                gap: 0.75rem;
                max-height: 0;
                overflow: hidden;
                transition: all 0.3s ease;
                margin-bottom: 0;
            }

            .filters-grid.expanded {
                max-height: 500px;
                margin-bottom: 1rem;
            }

            .filters-actions {
                flex-direction: column;
                gap: 0.75rem;
                max-height: 0;
                overflow: hidden;
                transition: all 0.3s ease;
            }

            .filters-actions.show-actions {
                max-height: 200px;
            }

            .btn-primary,
            .btn-secondary {
                width: 100%;
                padding: 0.65rem;
                font-size: 0.9rem;
            }

            /* Stats Mobile */
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                margin-bottom: 1.5rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-value {
                font-size: 1.5rem;
            }

            /* Table Mobile */
            .expenses-table-wrapper {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }

            .expenses-table {
                min-width: 600px;
            }

            .expenses-table th {
                padding: 0.75rem 0.5rem;
                font-size: 0.8rem;
            }

            .expenses-table td {
                padding: 0.75rem 0.5rem;
                font-size: 0.85rem;
            }

            /* Data Labels Mobile */
            @media (max-width: 600px) {
                .expenses-table {
                    display: block;
                    min-width: 100%;
                }

                .expenses-table thead {
                    display: none;
                }

                .expenses-table tbody {
                    display: block;
                    width: 100%;
                }

                .expenses-table tr {
                    display: block;
                    border: 1px solid #e2e8f0;
                    border-radius: 8px;
                    margin-bottom: 1rem;
                    overflow: hidden;
                }

                .expenses-table td {
                    display: block;
                    padding: 0.75rem;
                    text-align: right;
                    border-bottom: 1px solid #f1f5f9;
                    position: relative;
                    padding-left: 45%;
                }

                .expenses-table td:last-child {
                    border-bottom: none;
                }

                .expenses-table td[data-label]::before {
                    content: attr(data-label);
                    position: absolute;
                    left: 0.75rem;
                    font-weight: 600;
                    color: #475569;
                    text-align: left;
                    width: 40%;
                }

                .expenses-table td:first-child {
                    text-align: left;
                }

                .image-thumbnail {
                    width: 50px;
                    height: 50px;
                }

                .category-badge {
                    font-size: 0.75rem;
                    padding: 0.25rem 0.5rem;
                }

                .actions-cell {
                    justify-content: flex-start;
                    flex-direction: row;
                    gap: 0.5rem;
                }

                .btn-edit-small,
                .btn-delete-small {
                    padding: 0.35rem;
                }

                .btn-edit-small svg,
                .btn-delete-small svg {
                    width: 14px;
                    height: 14px;
                }

                .text-truncate {
                    max-width: 100%;
                    white-space: normal;
                    overflow: visible;
                    text-overflow: unset;
                }
            }

            /* Pagination Mobile */
            .pagination {
                gap: 0.25rem;
                padding: 1rem 0.5rem;
            }

            .pagination-btn {
                padding: 0.4rem 0.6rem;
                font-size: 0.85rem;
            }

            .pagination-info {
                margin-left: 0;
                margin-top: 0.5rem;
                width: 100%;
                text-align: center;
                font-size: 0.75rem;
            }

            /* FAB Mobile */
            .fab {
                width: 50px;
                height: 50px;
                bottom: 1.5rem;
                right: 1.5rem;
                font-size: 1.5rem;
                z-index: 1500;
                /* Assure qu'il reste visible même en mobile */
            }

            /* Modal Mobile */
            .modal-content {
                max-width: 95%;
                max-height: 85vh;
            }

            .modal-header h3 {
                font-size: 1.2rem;
            }

            .expense-form {
                padding: 1rem;
            }

            .form-group {
                margin-bottom: 1rem;
            }

            .form-actions {
                flex-direction: column;
                gap: 0.5rem;
            }

            .form-actions button {
                width: 100%;
            }
        }

        .message {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: #16a34a;
            color: #fff;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            z-index: 9999;
            font-size: 1rem;
            font-weight: 500;
            text-align: center;
            min-width: 260px;
            max-width: 90%;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
            animation: scaleIn 0.25s ease-out;
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: translate(-50%, -50%) scale(0.9);
            }

            to {
                opacity: 1;
                transform: translate(-50%, -50%) scale(1);
            }
        }
    </style>

</body>

</html>