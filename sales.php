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
    <title>DOFFC - Ventes</title>
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" />
    <script src="https://unpkg.com/vue@3/dist/vue.global.prod.js"></script>
    <link rel="icon" href="favicon.ico" type="image/x-icon">
    <!-- Axios CDN -->
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
</head>

<body>
    <div class="app" id="app">

        <div class="app-container">
            <?php include 'sidebar.php'; ?>

            <!-- Main Content -->
            <div class="main-content">
                <div class="content-header">
                    <button class="burger-btn" @click="sidebarOpen = !sidebarOpen">
                        <span></span>
                        <span></span>
                        <span></span>
                    </button>
                    <h2 class="page-title">Gestion des Ventes</h2>
                </div>

                <!-- Filters Section -->
                <div class="filters-section no-print">
                    <div class="search-filter">
                        <input
                            type="text"
                            v-model="filters.search"
                            placeholder="🔍 Rechercher un client..."
                            class="search-input" />
                        <button
                            class="toggle-filters-btn"
                            @click="showAllFilters = !showAllFilters">
                            ⚙️
                        </button>
                    </div>

                    <div
                        class="filters-grid"
                        :class="{ 'filters-hidden': !showAllFilters }">
                        <div class="filter-item">
                            <label>Client:</label>
                            <select v-model="filters.client">
                                <option value="">Tous les clients</option>
                                <option
                                    v-for="client in clients"
                                    :key="client.id"
                                    :value="client.id">
                                    {{ client.name }}
                                </option>
                            </select>
                        </div>
                        <div class="filter-item">
                            <label>Date début:</label>
                            <input type="date" v-model="filters.startDate" />
                        </div>
                        <div class="filter-item">
                            <label>Date fin:</label>
                            <input type="date" v-model="filters.endDate" />
                        </div>
                        <div class="filter-item">
                            <label>Grouper par:</label>
                            <select v-model="filters.groupBy">
                                <option value="">Aucun</option>
                                <option value="client">Client</option>
                                <option value="month">Mois</option>
                            </select>
                        </div>
                    </div>
                    <div class="filters-actions">
                        <button class="btn-secondary" @click="resetFilters">
                            Réinitialiser
                        </button>
                        <button class="btn-primary" @click="printReport">📄 Imprimer</button>
                    </div>
                </div>

                <!-- Message -->
                <div v-if="message" class="message no-print">{{ message }}</div>

                <!-- Statistiques -->
                <div class="stats-grid no-print">
                    <div class="stat-card">
                        <div class="stat-label">Total des ventes</div>
                        <div class="stat-value">{{ formatCurrency(totalSales) }}</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Nombre de ventes</div>
                        <div class="stat-value">{{ filteredSales.length }}</div>
                    </div>
                </div>

                <!-- Tableau des ventes -->
                <div class="table-container no-print">
                    <template v-if="filters.groupBy">
                        <div
                            v-for="(group, key) in paginatedGroupedSales"
                            :key="key"
                            class="group-section">
                            <h3 class="group-title">{{ getGroupTitle(key) }}</h3>
                            <div class="group-total">
                                Total: {{ formatCurrency(getGroupTotal(group)) }}
                            </div>
                            <div class="sales-table-wrapper">
                                <table class="sales-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Client</th>
                                            <th>Commentaire</th>
                                            <th>Montant</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="sale in group" :key="sale.id">
                                            <td data-label="Date">{{ formatDate(sale.date) }}</td>
                                            <td data-label="Client">
                                                <span class="client-badge">{{ sale.client_name }}</span>
                                            </td>
                                            <td data-label="Commentaire">{{ sale.comment || "-" }}</td>
                                            <td data-label="Montant" class="amount-cell">
                                                {{ formatCurrency(sale.amount) }}
                                            </td>
                                            <td data-label="Actions" class="actions-cell">
                                                <button class="btn-edit-small" @click="editSale(sale)">
                                                    <i class="fa-solid fa-pen" style="color: white"></i>
                                                </button>
                                                <button
                                                    class="btn-delete-small"
                                                    @click="deleteSale(sale.id)">
                                                    <i class="fa-solid fa-trash" style="color: white"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </template>

                    <template v-else>
                        <div class="sales-table-wrapper">
                            <table class="sales-table">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Client</th>
                                        <th>Commentaire</th>
                                        <th>Montant</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="sale in paginatedSales" :key="sale.id">
                                        <td data-label="Date">{{ formatDate(sale.date) }}</td>
                                        <td data-label="Client">
                                            <span class="client-badge">{{ sale.client_name }}</span>
                                        </td>
                                        <td data-label="Commentaire">{{ sale.comment || "-" }}</td>
                                        <td data-label="Montant" class="amount-cell">
                                            {{ formatCurrency(sale.amount) }}
                                        </td>
                                        <td data-label="Actions" class="actions-cell">
                                            <!-- Bouton Modifier -->
                                            <button
                                                class="btn-edit-small"
                                                @click="editSale(sale)"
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

                                            <!-- Bouton Supprimer -->
                                            <button
                                                class="btn-delete-small"
                                                @click="deleteSale(sale.id)"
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

                    <!-- Pagination -->
                    <div class="pagination">
                        <button
                            class="pagination-btn"
                            @click="currentPage--"
                            :disabled="currentPage === 1">
                            ◀ Précédent
                        </button>
                        <span class="pagination-info">Page {{ currentPage }} sur {{ totalPages }}</span>
                        <button
                            class="pagination-btn"
                            @click="currentPage++"
                            :disabled="currentPage === totalPages">
                            Suivant ▶
                        </button>
                    </div>
                </div>

                <!-- Floating Action Button -->
                <button class="fab no-print" @click="openModal()">+</button>

                <!-- Modal -->
                <div v-if="showModal" class="modal-overlay" @click="closeModal">
                    <div class="modal-content" @click.stop>
                        <div class="modal-header">
                            <h3>{{ editMode ? "Modifier une vente" : "Nouvelle vente" }}</h3>
                            <button class="modal-close" @click="closeModal">×</button>
                        </div>
                        <div class="modal-body">
                            <!-- Ajout du système de création de client -->
                            <div class="form-group">
                                <label>Client:</label>
                                <div class="client-selector-wrapper">
                                    <select
                                        v-if="!showNewClientForm"
                                        v-model="form.client_id"
                                        required
                                        class="form-control">
                                        <option value="">Sélectionner un client</option>
                                        <option
                                            v-for="client in clients"
                                            :key="client.id"
                                            :value="client.id">
                                            {{ client.name }}
                                        </option>
                                    </select>
                                    <button
                                        type="button"
                                        class="btn-toggle-client"
                                        @click="toggleNewClientForm"
                                        :title="
                    showNewClientForm
                      ? 'Sélectionner un client existant'
                      : 'Créer un nouveau client'
                  ">
                                        {{ showNewClientForm ? "←" : "+" }}
                                    </button>
                                </div>
                            </div>

                            <!-- Formulaire de nouveau client -->
                            <div v-if="showNewClientForm" class="new-client-form">
                                <h4>Nouveau Client</h4>
                                <div class="form-group">
                                    <label>Nom du client:</label>
                                    <input
                                        type="text"
                                        v-model="newClient.name"
                                        required
                                        class="form-control"
                                        placeholder="Nom du client" />
                                </div>
                                <div class="form-group">
                                    <label>Téléphone:</label>
                                    <input
                                        type="text"
                                        v-model="newClient.phone"
                                        class="form-control"
                                        placeholder="Téléphone" />
                                </div>
                                <button
                                    type="button"
                                    class="btn-create-client"
                                    @click="createClient"
                                    :disabled="!newClient.name">
                                    Créer et sélectionner
                                </button>
                            </div>

                            <div class="form-group">
                                <label>Date:</label>
                                <input
                                    type="date"
                                    v-model="form.date"
                                    required
                                    class="form-control" />
                            </div>
                            <div class="form-group">
                                <label>Montant:</label>
                                <input
                                    type="number"
                                    v-model.number="form.amount"
                                    required
                                    min="0"
                                    step="0.01"
                                    class="form-control" />
                            </div>
                            <div class="form-group">
                                <label>Commentaire:</label>
                                <textarea
                                    v-model="form.comment"
                                    rows="3"
                                    class="form-control"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn-secondary" @click="closeModal">Annuler</button>
                            <button class="btn-primary" @click="saveSale">
                                {{ editMode ? "Modifier" : "Créer" }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Zone d'impression avec design moderne -->
                <div id="print-area" class="print-area">
                    <div class="print-header">
                        <h1>DOFFOU CORPORATE</h1>
                        <p>
                            <strong>IFU:</strong> 0214578952 | <strong>Tél:</strong> 0196563671
                        </p>
                        <p>Commercialisation de concassés et de sable lagunaire</p>
                        <h2>Rapport des Ventes</h2>
                        <p><strong>Période:</strong> {{ getPrintDateRange() }}</p>
                        <p class="date-print">Généré le {{ formatDate(new Date()) }}</p>
                    </div>

                    <div class="print-stats">
                        <div class="print-stats-item">
                            <span class="print-stats-label">Total des ventes</span>
                            <span class="print-stats-value">{{
              formatCurrency(totalSales)
            }}</span>
                        </div>
                        <div class="print-stats-item">
                            <span class="print-stats-label">Nombre de ventes</span>
                            <span class="print-stats-value">{{ filteredSales.length }}</span>
                        </div>
                    </div>

                    <table class="print-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Client</th>
                                <th>Commentaire</th>
                                <th style="text-align: right">Montant</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="sale in filteredSales" :key="sale.id">
                                <td>{{ formatDate(sale.date) }}</td>
                                <td>{{ sale.client_name }}</td>
                                <td>{{ sale.comment || "-" }}</td>
                                <td style="text-align: right">
                                    {{ formatCurrency(sale.amount) }}
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="3" style="text-align: right">
                                    <strong>TOTAL GÉNÉRAL:</strong>
                                </td>
                                <td style="text-align: right">
                                    <strong>{{ formatCurrency(totalSales) }}</strong>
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
    </div>


    <script>
        axios.defaults.baseURL = "https://doffc.xo.je/api/";
        // axios.defaults.baseURL = "api/";
        const {
            createApp
        } = Vue;

        createApp({
            data() {
                return {
                    sidebarOpen: false,
                    showModal: false, // Changed from showForm to showModal for consistency
                    loading: false,
                    message: "",
                    editMode: false, // Changed from editingSale to editMode
                    sales: [],
                    clients: [],
                    currentPage: 1,
                    itemsPerPage: 10,
                    filters: {
                        search: "",
                        client: "",
                        startDate: "",
                        endDate: "",
                        groupBy: "",
                    },
                    showAllFilters: false,
                    form: {
                        date: "",
                        client_id: "",
                        comment: "",
                        amount: "",
                    },
                    showNewClientForm: false,
                    loadingClient: false, // This variable seems to be unused in the new code snippet provided.
                    newClient: {
                        name: "",
                        phone: "",
                    },
                };
            },
            computed: {
                filteredSales() {
                    let filtered = [...this.sales];

                    // Filtrer par recherche texte
                    if (this.filters.search) {
                        const searchLower = this.filters.search.toLowerCase();
                        filtered = filtered.filter(
                            (s) =>
                            s.client_name.toLowerCase().includes(searchLower) ||
                            (s.comment && s.comment.toLowerCase().includes(searchLower)),
                        );
                    }

                    // Filtrer par client
                    if (this.filters.client) {
                        filtered = filtered.filter((s) => s.client_id == this.filters.client);
                    }

                    // Filtrer par date de début
                    if (this.filters.startDate) {
                        filtered = filtered.filter((s) => s.date >= this.filters.startDate);
                    }

                    // Filtrer par date de fin
                    if (this.filters.endDate) {
                        filtered = filtered.filter((s) => s.date <= this.filters.endDate);
                    }

                    return filtered;
                },
                totalPages() {
                    return Math.ceil(this.filteredSales.length / this.itemsPerPage);
                },
                paginatedSales() {
                    const start = (this.currentPage - 1) * this.itemsPerPage;
                    const end = start + this.itemsPerPage;
                    return this.filteredSales.slice(start, end);
                },
                // visiblePages() is removed from the original code, assuming it's no longer needed or handled differently.
                groupedSales() {
                    if (!this.filters.groupBy) return {};

                    const groups = {};

                    this.filteredSales.forEach((sale) => {
                        let key;

                        if (this.filters.groupBy === "client") {
                            key = sale.client_id;
                        } else if (this.filters.groupBy === "month") {
                            key = sale.date.substring(0, 7);
                        } else if (this.filters.groupBy === "day") {
                            // This option was removed in the updates.
                            key = sale.date;
                        }

                        if (!groups[key]) {
                            groups[key] = [];
                        }
                        groups[key].push(sale);
                    });

                    return groups;
                },
                paginatedGroupedSales() {
                    const groups = this.groupedSales;
                    const result = {};

                    // The pagination logic for grouped sales needs to be re-evaluated based on the number of groups and items per group.
                    // For now, we'll slice the groups themselves, not the items within. This might need adjustment.
                    const groupKeys = Object.keys(groups);
                    const start = (this.currentPage - 1) * this.itemsPerPage;
                    const end = start + this.itemsPerPage;
                    const paginatedGroupKeys = groupKeys.slice(start, end);

                    paginatedGroupKeys.forEach((key) => {
                        result[key] = groups[key];
                    });

                    return result;
                },
                totalSales() {
                    return this.filteredSales.reduce(
                        (sum, s) => sum + parseFloat(s.amount),
                        0,
                    );
                },
                averageSale() {
                    return this.filteredSales.length > 0 ?
                        this.totalSales / this.filteredSales.length :
                        0;
                },
            },
            watch: {
                "filters.search"() {
                    this.currentPage = 1;
                },
                "filters.client"() {
                    this.currentPage = 1;
                },
                "filters.startDate"() {
                    this.currentPage = 1;
                },
                "filters.endDate"() {
                    this.currentPage = 1;
                },
                "filters.groupBy"(newVal) {
                    this.currentPage = 1;
                    if (newVal) {
                        // Logique supplémentaire si nécessaire
                    }
                },
            },
            mounted() {
                this.loadClients();
                this.loadSales();
                // Initialize form date to today's date
                this.form.date = new Date().toISOString().split("T")[0];
                // Set initial page size if not already defined
                if (!this.itemsPerPage) {
                    this.itemsPerPage = 10;
                }
            },
            methods: {
                async loadSales() {
                    const endpoint = "sales.php"; // juste le fichier, baseURL sera ajouté automatiquement
                    console.log("Base URL Axios:", axios.defaults.baseURL);
                    console.log("Endpoint:", endpoint);

                    try {
                        const response = await axios.get(endpoint);

                        console.log("URL utilisée par Axios:", response.config.url);
                        console.log("Réponse du backend:", response.data);

                        if (response.data.success) {
                            this.sales = response.data.data;
                        } else {
                            this.message =
                                response.data.message || "Erreur lors du chargement des ventes";
                            console.error("Error loading sales:", response.data.message);
                        }
                    } catch (error) {
                        this.message = "Erreur lors du chargement des ventes";
                        console.error("Erreur Axios:", error);
                        console.log("URL en erreur:", error.config?.url);
                    }
                },

                async loadClients() {
                    const endpoint = "clients.php"; // juste le fichier
                    console.log("Base URL Axios:", axios.defaults.baseURL);
                    console.log("Endpoint:", endpoint);

                    try {
                        const response = await axios.get(endpoint);

                        console.log("URL utilisée par Axios:", response.config.url);
                        console.log("Réponse du backend:", response.data);

                        if (response.data.success) {
                            this.clients = response.data.data;
                        } else {
                            console.error("Error loading clients:", response.data.message);
                        }
                    } catch (error) {
                        console.error("Erreur lors du chargement des clients:", error);
                        console.log("URL en erreur:", error.config?.url);
                    }
                },

                toggleSidebar() {
                    this.sidebarOpen = !this.sidebarOpen;
                },
                openModal() {
                    // Renamed from openForm to openModal
                    this.showModal = true;
                    this.editMode = false; // Renamed from editingSale to editMode
                    this.resetForm();
                },
                closeModal() {
                    // Renamed from closeForm to closeModal
                    this.showModal = false;
                    this.editMode = false;
                    this.showNewClientForm = false;
                    this.newClient = {
                        name: "",
                        phone: ""
                    };
                    this.form = {
                        client_id: "",
                        date: new Date().toISOString().split("T")[0],
                        amount: 0,
                        comment: "",
                    };
                },
                editSale(sale) {
                    // Activer le mode édition
                    this.editMode = true;

                    // Préparer le formulaire avec toutes les données nécessaires
                    this.form = {
                        id: sale.id, // Obligatoire pour l'update
                        client_id: sale.client_id,
                        date: sale.date,
                        comment: sale.comment || "", // Assurer que comment n'est jamais undefined
                        amount: sale.amount,
                    };

                    // Ouvrir la modale pour modification
                    this.showModal = true;

                    // Logs pour debug
                    console.log("Mode édition activé:", this.editMode);
                    console.log("Vente à éditer:", sale);
                    console.log("Formulaire préparé:", this.form);
                },
                resetForm() {
                    this.form = {
                        date: new Date().toISOString().split("T")[0],
                        client_id: "",
                        comment: "",
                        amount: "",
                    };
                    this.newClient = {
                        name: "",
                        phone: ""
                    };
                    this.showNewClientForm = false;
                },
                toggleNewClientForm() {
                    this.showNewClientForm = !this.showNewClientForm;
                    if (!this.showNewClientForm) {
                        this.newClient = {
                            name: "",
                            phone: ""
                        };
                    }
                },

                async createClient() {
                    // Vérification des champs obligatoires
                    if (!this.newClient.name) {
                        alert("Le nom du client est requis");
                        return;
                    }
                    if (!this.newClient.phone) {
                        alert("Le numéro de téléphone est requis");
                        return;
                    }

                    const endpoint = "clients.php"; // juste le fichier
                    const payload = {
                        action: "create",
                        name: this.newClient.name,
                        phone: this.newClient.phone,
                    };

                    // LOGS
                    console.log("Base URL Axios:", axios.defaults.baseURL);
                    console.log("Endpoint:", endpoint);
                    console.log("Payload envoyé:", payload);

                    try {
                        const response = await axios.post(endpoint, payload);
                        console.log("Réponse backend:", response.data);

                        const success = response.data.success;
                        if (!success) {
                            alert(response.data.error || "Erreur lors de la création du client");
                            return;
                        }

                        const client = response.data.client;
                        if (!client) {
                            console.error("Client non retourné par le backend");
                            alert("Erreur: le client n'a pas été retourné");
                            return;
                        }

                        this.clients.push(client);
                        this.form.client_id = client.id;

                        alert("Client créé avec succès !");
                        this.newClient = {
                            name: "",
                            phone: ""
                        };
                        this.showNewClientForm = false;
                    } catch (error) {
                        console.error("Erreur Axios:", error);
                        console.log("URL en erreur:", error.config?.url);
                        alert("Une erreur est survenue !");
                    }
                },

                async saveSale() {
                    this.loading = true;
                    const endpoint = "sales.php";
                    const action = this.editMode ? "update" : "create";
                    const payload = {
                        action,
                        ...this.form
                    };
                    if (this.editMode) payload.id = this.form.id;

                    // LOGS
                    console.log("Base URL Axios:", axios.defaults.baseURL);
                    console.log("Endpoint:", endpoint);
                    console.log("Payload envoyé:", payload);

                    try {
                        const response = await axios.post(endpoint, payload);
                        console.log("Réponse backend:", response.data);

                        const success = response.data.success;
                        const message = success ?
                            this.editMode ? "Vente modifiée avec succès" : "Vente créée avec succès" :
                            response.data.error || "Erreur lors de l'enregistrement";

                        this.showPopup(message, success);

                        if (success) {
                            this.loadSales();
                            this.closeModal();
                            this.editMode = false;
                            this.form = {};
                        }
                    } catch (error) {
                        console.error("Erreur Axios:", error);
                        console.log("URL en erreur:", error.config?.url);
                        this.showPopup("Erreur lors de l'enregistrement de la vente", false);
                    } finally {
                        this.loading = false;
                    }
                },

                async deleteSale(id) {
                    if (!confirm("Êtes-vous sûr de vouloir supprimer cette vente ?")) return;

                    const endpoint = "sales.php";
                    const payload = {
                        action: "delete",
                        id
                    };

                    // LOGS
                    console.log("Base URL Axios:", axios.defaults.baseURL);
                    console.log("Endpoint:", endpoint);
                    console.log("Payload envoyé:", payload);

                    try {
                        const response = await axios.post(endpoint, payload);
                        console.log("Réponse backend:", response.data);

                        const success = response.data.success;
                        const message = success ? "Vente supprimée avec succès" : response.data.message || "Erreur lors de la suppression";

                        this.showPopup(message, success);

                        if (success) this.loadSales();
                    } catch (error) {
                        console.error("Erreur Axios:", error);
                        console.log("URL en erreur:", error.config?.url);
                        this.showPopup("Erreur lors de la suppression de la vente", false);
                    }
                },

                // Fonction utilitaire pour les popups
                showPopup(message, success = true) {
                    const popup = document.createElement("div");
                    popup.textContent = message;
                    popup.style.position = "fixed";
                    popup.style.top = "20px";
                    popup.style.right = "20px";
                    popup.style.padding = "15px 25px";
                    popup.style.borderRadius = "8px";
                    popup.style.color = "white";
                    popup.style.fontWeight = "bold";
                    popup.style.boxShadow = "0 4px 8px rgba(0,0,0,0.2)";
                    popup.style.zIndex = 1000;
                    popup.style.opacity = "0";
                    popup.style.transition = "all 0.3s ease";
                    popup.style.backgroundColor = success ? "#4CAF50" : "#f44336";

                    document.body.appendChild(popup);

                    setTimeout(() => {
                        popup.style.opacity = "0.95";
                    }, 50);
                    setTimeout(() => {
                        popup.style.opacity = "0";
                        setTimeout(() => document.body.removeChild(popup), 300);
                    }, 3000);
                },
                resetFilters() {
                    this.filters = {
                        client: "",
                        startDate: "",
                        endDate: "",
                        groupBy: "",
                    };
                    // Force re-rendering or re-calculation if filters change pagination
                    this.currentPage = 1;
                },
                formatDate(date) {
                    if (!date) return "";
                    const d = new Date(date);
                    // Use consistent date formatting
                    return d.toLocaleDateString("fr-FR", {
                        day: "2-digit",
                        month: "2-digit",
                        year: "numeric",
                    });
                },
                formatCurrency(amount) {
                    if (typeof amount !== "number") {
                        amount = parseFloat(amount);
                    }
                    if (isNaN(amount)) {
                        return "N/A";
                    }
                    return new Intl.NumberFormat("fr-FR", {
                        style: "currency",
                        currency: "XOF",
                        minimumFractionDigits: 0, // Set to 0 for whole numbers
                        maximumFractionDigits: 2, // Set to 2 for two decimal places
                    }).format(amount);
                },
                getGroupTitle(key) {
                    if (this.filters.groupBy === "client") {
                        const client = this.clients.find((c) => c.id == key);
                        return client ? client.name : "Client inconnu";
                    } else if (this.filters.groupBy === "month") {
                        const [year, month] = key.split("-");
                        return new Date(year, month - 1).toLocaleDateString("fr-FR", {
                            year: "numeric",
                            month: "long",
                        });
                    } else if (this.filters.groupBy === "day") {
                        // This option was removed in the updates.
                        return this.formatDate(key);
                    }
                    return key;
                },
                getGroupTotal(group) {
                    return group.reduce((sum, sale) => sum + parseFloat(sale.amount), 0);
                },
                getPrintDateRange() {
                    let dateRange = "";
                    if (this.filters.startDate && this.filters.endDate) {
                        dateRange = `${this.formatDate(
          this.filters.startDate,
        )} au ${this.formatDate(this.filters.endDate)}`;
                    } else if (this.filters.startDate) {
                        dateRange = `À partir du ${this.formatDate(this.filters.startDate)}`;
                    } else if (this.filters.endDate) {
                        dateRange = `Jusqu'au ${this.formatDate(this.filters.endDate)}`;
                    } else {
                        dateRange = "Toutes périodes confondues";
                    }
                    return dateRange;
                },
                printReport() {
                    window.print();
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

        /* Sidebar avec la charte graphique bleue d'Expenses.vue */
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

        .sidebar-overlay {
            display: none;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            transition: margin-left 0.3s ease;
        }

        .content-header {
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

        /* Filtres avec la charte graphique bleue */
        .filters-section {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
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

        /* Stats avec la charte graphique bleue */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
        }

        .stat-label {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 0.75rem;
            font-weight: 500;
        }

        .stat-value {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1e40af;
        }

        /* Table */
        .table-container {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        }

        .group-section {
            margin-bottom: 2rem;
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

        .sales-table-wrapper {
            overflow-x: auto;
        }

        .sales-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sales-table th {
            background: #f1f5f9;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #1e40af;
            border-bottom: 2px solid #e2e8f0;
            font-size: 0.95rem;
        }

        .sales-table td {
            padding: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }

        .client-badge {
            display: inline-block;
            padding: 0.35rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            background: #dbeafe;
            color: #1e40af;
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

        .btn-edit-small,
        .btn-delete-small {
            padding: 0.5rem 0.75rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .btn-edit-small {
            background: #3b82f6;
            color: white;
        }

        .btn-edit-small:hover {
            background: #2563eb;
            transform: translateY(-2px);
        }

        .btn-delete-small {
            background: #ef4444;
            color: white;
        }

        .btn-delete-small:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }

        /* Ajout des styles pour le sélecteur de client et le formulaire de nouveau client */
        .client-selector-wrapper {
            display: flex;
            gap: 0.5rem;
            align-items: center;
        }

        .client-selector-wrapper select {
            flex: 1;
        }

        .btn-toggle-client {
            width: 40px;
            height: 40px;
            border: 2px dashed #3b82f6;
            background: white;
            color: #3b82f6;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1.5rem;
            font-weight: bold;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .btn-toggle-client:hover {
            background: #3b82f6;
            color: white;
            transform: scale(1.05);
        }

        .new-client-form {
            background: #f1f5f9;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border: 2px dashed #3b82f6;
        }

        .new-client-form h4 {
            color: #1e40af;
            margin-bottom: 1rem;
            font-size: 1rem;
        }

        .btn-create-client {
            width: 100%;
            padding: 0.75rem;
            background: #10b981;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 0.5rem;
        }

        .btn-create-client:hover:not(:disabled) {
            background: #059669;
            transform: translateY(-2px);
        }

        .btn-create-client:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 2px solid #f1f5f9;
        }

        .pagination-btn {
            padding: 0.75rem 1.25rem;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .pagination-btn:hover:not(:disabled) {
            background: #2563eb;
            transform: translateY(-2px);
        }

        .pagination-btn:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
        }

        .pagination-info {
            font-weight: 600;
            color: #475569;
        }

        /* FAB */
        .fab {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            width: 60px;
            height: 60px;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 2rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
            transition: all 0.3s;
            z-index: 100;
        }

        .fab:hover {
            background: #2563eb;
            transform: scale(1.1) rotate(90deg);
            box-shadow: 0 6px 20px rgba(59, 130, 246, 0.5);
        }

        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }

        .modal-content {
            background: white;
            border-radius: 16px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1.5rem;
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
            color: white;
        }

        .modal-header h3 {
            font-size: 1.5rem;
            font-weight: 700;
        }

        .modal-close {
            background: none;
            border: none;
            color: white;
            font-size: 2rem;
            cursor: pointer;
            padding: 0;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
        }

        .modal-close:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .modal-body {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #475569;
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
            padding: 1.5rem;
            background: #f8fafc;
        }

        /* Styles d'impression */
        .print-area {
            display: none !important;
            position: absolute;
            left: -9999px;
            top: -9999px;
            width: 0;
            height: 0;
            overflow: hidden;
            visibility: hidden;
        }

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
                position: static !important;
                left: auto !important;
                top: auto !important;
            }

            #print-area {
                display: block !important;
                width: 100% !important;
                height: auto !important;
                overflow: visible !important;
                left: 0 !important;
                top: 0 !important;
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
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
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

        /* Styles pour les filtres de recherche et mobile */
        .search-filter {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .search-input {
            flex: 1;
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
            background: #1e3a8a;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            min-width: 48px;
        }

        .toggle-filters-btn:hover {
            background: #1e40af;
        }

        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }

        .filters-grid.filters-hidden {
            display: none;
        }

        /* Data labels pour les tableaux en mobile */
        @media (max-width: 768px) {
            .sales-table th {
                display: none;
            }

            .sales-table td {
                display: block;
                padding: 0.75rem;
                text-align: right;
                border: none;
                border-bottom: 1px solid #f1f5f9;
                word-wrap: break-word;
                overflow-wrap: break-word;
            }

            .sales-table td:before {
                content: attr(data-label);
                float: left;
                font-weight: 600;
                color: #1e40af;
                text-align: left;
            }

            .sales-table tr {
                display: block;
                margin-bottom: 1rem;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 1rem;
                background: white;
            }

            .sales-table tbody tr:nth-child(even) {
                background: #f9fafb;
            }

            .sales-table .actions-cell {
                display: flex;
                flex-direction: row;
                gap: 0.5rem;
                text-align: left;
            }

            .search-filter {
                flex-direction: column;
            }

            .toggle-filters-btn {
                width: 100%;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .filters-actions {
                flex-direction: column;
            }

            .filters-actions button {
                width: 100%;
            }

            .fab {
                bottom: 1.5rem;
                right: 1.5rem;
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }

            .sidebar {
                width: 100%;
                max-width: 280px;
            }

            .sidebar.sidebar-open {
                transform: translateX(0);
            }

            .burger-btn {
                display: flex;
            }
        }

        @media (max-width: 600px) {
            .sales-table td {
                padding: 0.5rem;
                font-size: 0.85rem;
            }

            .stat-value {
                font-size: 1.5rem;
            }

            .search-input {
                font-size: 14px;
            }
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar-open {
                transform: translateX(0);
            }

            .close-btn {
                display: block;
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
            }

            .burger-btn {
                display: flex;
            }

            .filters-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .fab {
                bottom: 1.5rem;
                right: 1.5rem;
            }

            .pagination {
                font-size: 0.85rem;
            }

            .pagination-btn {
                padding: 0.6rem 1rem;
            }
        }
    </style>

</body>

</html>