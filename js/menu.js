// Menu data
const menuData = [
    {
        id: 1,
        name: "Tavë Tradicionale",
        price: "€12",
        description: "Tavë tradicionale me mish viçi, patëllxhanë dhe speca të ëmbël",
        image: "images/Tavë tradicionale me mish viçi, patëllxhanë dhe speca të ëmbël.jpg",
        category: "main-courses",
        tags: ["recommended"]
    },
    {
        id: 2,
        name: "Jani me Fasule",
        price: "€8",
        description: "Fasule të zier në mënyrë tradicionale me mish thelbi dhe erëza",
        image: "https://images.unsplash.com/photo-1563379926898-05f4575a45d8?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80",
        category: "main-courses",
        tags: ["traditional"]
    },
    {
        id: 3,
        name: "Sallatë e Shtëpisë",
        price: "€5",
        description: "Sallatë e freskët me domate, tranguj, speca, qepë dhe djathë feta",
        image: "https://images.unsplash.com/photo-1546069901-ba9599a7e63c?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80",
        category: "appetizers",
        tags: ["vegetarian"]
    },
    {
        id: 4,
        name: "Supë Krem me Kërpudha",
        price: "€4",
        description: "Supë e kremtë me kërpudha të freskëta dhe erëza",
        image: "https://images.unsplash.com/photo-1476124369491-e7addf5db371?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80",
        category: "appetizers",
        tags: ["vegetarian"]
    },
    {
        id: 5,
        name: "Bakllava",
        price: "€4",
        description: "Ëmbëlsirë e ëmbël me shtresa të holla të brumit, arra dhe sherbet",
        image: "images/Bakllava.jpeg",
        category: "desserts",
        tags: ["traditional"]
    },
    {
        id: 6,
        name: "Trileçe",
        price: "€4.5",
        description: "Ëmbëlsirë me tre lloje qumështi dhe karamel",
        image: "images/Trileqe.jpg",
        category: "desserts",
        tags: []
    },
    {
        id: 7,
        name: "Raki Lokal",
        price: "€3",
        description: "Raki tradicionale e bërë nga frutat e zonës",
        image: "images/rakit.webp",
        category: "drinks",
        tags: ["traditional"]
    },
    {
        id: 8,
        name: "Verë e Kuqe Lokale",
        price: "€15",
        description: "Verë e kuqe e cilësisë së lartë nga vreshtat vendase",
        image: "https://images.unsplash.com/photo-1506377247377-2a5b3b417ebb?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80",
        category: "drinks",
        tags: []
    },
    {
        id: 9,
        name: "Qofte në Zgarë",
        price: "€9",
        description: "Qofte të mishit të viçit me erëza dhe speca të ëmbël",
        image: "https://images.unsplash.com/photo-1594041680534-e8c8cdebd659?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80",
        category: "main-courses",
        tags: ["spicy"]
    },
    {
        id: 10,
        name: "Pite me Spinaq",
        price: "€6",
        description: "Pite me spinaq të freskët dhe djathë",
        image: "images/Pite me spinaq.jpeg",
        category: "appetizers",
        tags: ["vegetarian"]
    },
    {
        id: 11,
        name: "Lëng Portokalli i Freskët",
        price: "€3",
        description: "Lëng portokalli i shtrydhur në moment",
        image: "https://images.unsplash.com/photo-1613478223719-2ab802602423?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80",
        category: "drinks",
        tags: ["vegetarian"]
    },
    {
        id: 12,
        name: "Krem Karamele",
        price: "€4.5",
        description: "Krem i butë karamele me çokollatë të zezë",
        image: "https://images.unsplash.com/photo-1563729784474-d77dbb933a9e?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80",
        category: "desserts",
        tags: []
    }
];

// DOM Elements
const menuItemsContainer = document.getElementById('menuItems');
const categoryButtons = document.querySelectorAll('.category-btn');

// Initialize menu
document.addEventListener('DOMContentLoaded', function() {
    displayMenuItems('all');
    setupCategoryFilters();
});

// Display menu items based on category
function displayMenuItems(category) {
    menuItemsContainer.innerHTML = '';
    
    const filteredItems = category === 'all' 
        ? menuData 
        : menuData.filter(item => item.category === category);
    
    if (filteredItems.length === 0) {
        menuItemsContainer.innerHTML = '<p class="no-items">Nuk ka artikuj në këtë kategori.</p>';
        return;
    }
    
    filteredItems.forEach(item => {
        const menuItemElement = createMenuItemElement(item);
        menuItemsContainer.appendChild(menuItemElement);
    });
}

// Create menu item element
function createMenuItemElement(item) {
    const menuItem = document.createElement('div');
    menuItem.className = 'menu-item';
    menuItem.setAttribute('data-category', item.category);
    
    const tagsHTML = item.tags.map(tag => 
        `<span class="menu-tag ${tag}">${getTagLabel(tag)}</span>`
    ).join('');
    
    menuItem.innerHTML = `
        <img src="${item.image}" alt="${item.name}" class="menu-item-img">
        <div class="menu-item-content">
            <div>
                <div class="menu-item-header">
                    <h3 class="menu-item-title">${item.name}</h3>
                    <span class="menu-item-price">${item.price}</span>
                </div>
                <p class="menu-item-description">${item.description}</p>
            </div>
            <div class="menu-item-tags">
                ${tagsHTML}
            </div>
        </div>
    `;
    
    return menuItem;
}

// Get tag label
function getTagLabel(tag) {
    const tagLabels = {
        'vegetarian': 'Vegjetarian',
        'spicy': 'I Djegshëm',
        'recommended': 'E Rekomanduar',
        'traditional': 'Tradicionale'
    };
    
    return tagLabels[tag] || tag;
}

// Setup category filters
function setupCategoryFilters() {
    categoryButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Remove active class from all buttons
            categoryButtons.forEach(btn => btn.classList.remove('active'));
            
            // Add active class to clicked button
            this.classList.add('active');
            
            // Filter menu items
            const category = this.getAttribute('data-category');
            displayMenuItems(category);
        });
    });
}

// Add smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        e.preventDefault();
        
        const targetId = this.getAttribute('href');
        if (targetId === '#') return;
        
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
            window.scrollTo({
                top: targetElement.offsetTop - 100,
                behavior: 'smooth'
            });
        }
    });
});