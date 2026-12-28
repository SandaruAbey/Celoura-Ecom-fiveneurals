
// Product data
const products = [
    {
        id: 1,
        name: "Ceylon Cinnamon Sticks",
        price: 12.99,
        originalPrice: 15.99,
        image: "https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=300&h=300&fit=crop",
        category: "spices",
        rating: 4.8,
        description: "Premium quality Ceylon cinnamon sticks, known for their sweet and delicate flavor."
    },
    {
        id: 2,
        name: "Black Pepper Whole",
        price: 8.99,
        originalPrice: 11.99,
        image: "https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=300&h=300&fit=crop",
        category: "spices",
        rating: 4.7,
        description: "Freshly harvested whole black peppercorns with intense aroma and flavor."
    },
    {
        id: 3,
        name: "Ceylon Tea Premium",
        price: 18.99,
        originalPrice: 22.99,
        image: "https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=300&h=300&fit=crop",
        category: "tea",
        rating: 4.9,
        description: "High-grown Ceylon tea with a distinctive flavor and golden color."
    },
    {
        id: 4,
        name: "Green Tea Ceylon",
        price: 16.99,
        image: "https://images.unsplash.com/photo-1627435601361-ec25f5b1d0e5?w=300&h=300&fit=crop",
        category: "tea",
        rating: 4.6,
        description: "Organic green tea from the hills of Sri Lanka, rich in antioxidants."
    },
    {
        id: 5,
        name: "Fresh Pineapple",
        price: 6.99,
        image: "https://images.unsplash.com/photo-1550258987-190a2d41a8ba?w=300&h=300&fit=crop",
        category: "fruits",
        rating: 4.5,
        description: "Sweet and juicy tropical pineapples, fresh from Ceylon farms."
    },
    {
        id: 6,
        name: "Mango (King Coconut)",
        price: 9.99,
        originalPrice: 12.99,
        image: "https://images.unsplash.com/photo-1553279768-865429fa0078?w=300&h=300&fit=crop",
        category: "fruits",
        rating: 4.8,
        description: "Premium quality mangoes with exceptional sweetness and aroma."
    },
    {
        id: 7,
        name: "Coconut Oil (Virgin)",
        price: 14.99,
        image: "https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=300&h=300&fit=crop",
        category: "coconut",
        rating: 4.7,
        description: "Pure virgin coconut oil, cold-pressed for maximum nutrition."
    },
    {
        id: 8,
        name: "Desiccated Coconut",
        price: 7.99,
        originalPrice: 9.99,
        image: "https://images.unsplash.com/photo-1605259911186-0751d7c8227a?w=300&h=300&fit=crop",
        category: "coconut",
        rating: 4.4,
        description: "Finely shredded coconut, perfect for baking and cooking."
    },
    {
        id: 9,
        name: "Cardamom Pods",
        price: 24.99,
        originalPrice: 29.99,
        image: "https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=300&h=300&fit=crop",
        category: "spices",
        rating: 4.9,
        description: "Aromatic green cardamom pods, essential for authentic Ceylon cuisine."
    },
    {
        id: 10,
        name: "Cloves Whole",
        price: 13.99,
        image: "https://images.unsplash.com/photo-1580619305218-8423a7ef79b4?w=300&h=300&fit=crop",
        category: "spices",
        rating: 4.6,
        description: "Whole cloves with intense flavor and medicinal properties."
    },
    {
        id: 11,
        name: "Earl Grey Ceylon",
        price: 21.99,
        originalPrice: 25.99,
        image: "https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=300&h=300&fit=crop",
        category: "tea",
        rating: 4.8,
        description: "Classic Earl Grey blend with Ceylon tea base and bergamot oil."
    },
    {
        id: 12,
        name: "Passion Fruit",
        price: 11.99,
        image: "https://images.unsplash.com/photo-1550258987-190a2d41a8ba?w=300&h=300&fit=crop",
        category: "fruits",
        rating: 4.7,
        description: "Exotic passion fruits with intense tropical flavor and aroma."
    },
    {
        id: 13,
        name: "Coconut Milk Powder",
        price: 9.99,
        originalPrice: 12.99,
        image: "https://images.unsplash.com/photo-1474979266404-7eaacbcd87c5?w=300&h=300&fit=crop",
        category: "coconut",
        rating: 4.5,
        description: "Premium coconut milk powder for cooking and beverages."
    },
    {
        id: 14,
        name: "Turmeric Powder",
        price: 6.99,
        image: "https://images.unsplash.com/photo-1596040033229-a9821ebd058d?w=300&h=300&fit=crop",
        category: "spices",
        rating: 4.8,
        description: "Pure turmeric powder with high curcumin content and vibrant color."
    },
    {
        id: 15,
        name: "White Tea Ceylon",
        price: 34.99,
        originalPrice: 39.99,
        image: "https://images.unsplash.com/photo-1627435601361-ec25f5b1d0e5?w=300&h=300&fit=crop",
        category: "tea",
        rating: 4.9,
        description: "Rare white tea with delicate flavor and exceptional health benefits."
    },
    {
        id: 16,
        name: "Dragon Fruit",
        price: 15.99,
        image: "https://images.unsplash.com/photo-1553279768-865429fa0078?w=300&h=300&fit=crop",
        category: "fruits",
        rating: 4.6,
        description: "Exotic dragon fruit with mild sweet flavor and stunning appearance."
    }
];

// Get product by ID
function getProductById(id) {
    return products.find(product => product.id === parseInt(id));
}

// Get products by category
function getProductsByCategory(category) {
    return products.filter(product => product.category === category);
}

// Search products
function searchProducts(query) {
    return products.filter(product => 
        product.name.toLowerCase().includes(query.toLowerCase()) ||
        product.category.toLowerCase().includes(query.toLowerCase()) ||
        (product.description && product.description.toLowerCase().includes(query.toLowerCase()))
    );
}
