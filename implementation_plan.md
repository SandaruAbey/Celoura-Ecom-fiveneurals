# 🤖 CrewAI Agents for Ceylon Harvester E-Commerce

## Overview

Two separate AI agents powered by **CrewAI + Ollama (Qwen3 8B)** for the Ceylon Harvester Laravel e-commerce platform.

---

## 🏗️ Architecture

```mermaid
graph TB
    subgraph "Laravel App (Existing)"
        A[Admin Panel Forms] -->|AJAX calls| B[FastAPI Backend]
        C[User Frontend Chat] -->|AJAX calls| B
    end

    subgraph "Python AI Service (New - Port 8080)"
        B[FastAPI Server]
        B --> D[Agent 1: Admin Form Assistant]
        B --> E[Agent 2: Sales Chatbot]
        D --> F[CrewAI Crew]
        E --> G[CrewAI Crew]
        F --> H[Ollama - Qwen3 8B]
        G --> H
        G --> I[(MySQL DB - ecom)]
    end

    style B fill:#4f46e5,color:white
    style H fill:#059669,color:white
    style I fill:#d97706,color:white
```

---

## 📦 Project Structure

```
d:\AI\ECOM\ecom\ecom-ai-agents\
├── .env                        # Environment variables
├── requirements.txt            # Python dependencies
├── main.py                     # FastAPI server entry point
├── config.py                   # Configuration (DB, Ollama, etc.)
├── db.py                       # MySQL database connection
├── agents/
│   ├── __init__.py
│   ├── admin_agent/
│   │   ├── __init__.py
│   │   ├── agent.py            # Admin form-fill agent definition
│   │   ├── tasks.py            # Tasks: image analysis, form filling
│   │   └── tools.py            # Tools: image analyzer, slug generator
│   └── sales_agent/
│       ├── __init__.py
│       ├── agent.py            # Sales chatbot agent definition
│       ├── tasks.py            # Tasks: product search, recommendation
│       └── tools.py            # Tools: DB search, product matcher
├── schemas/
│   ├── __init__.py
│   ├── admin_schemas.py        # Pydantic models for admin requests/responses
│   └── sales_schemas.py        # Pydantic models for sales requests/responses
└── utils/
    ├── __init__.py
    └── image_utils.py          # Image processing utilities
```

---

## Agent 1: Admin Form Assistant 🔧

### Purpose
When admin uploads an image or starts filling a form, this agent **analyzes the image** and **auto-suggests** values for remaining fields.

### How It Works

| Step | Action | Details |
|------|--------|---------|
| 1 | Admin uploads image | On the category/product create form |
| 2 | Frontend sends image to API | `POST /api/admin/analyze-image` |
| 3 | Agent analyzes image | Uses Qwen3 vision capabilities to understand the image |
| 4 | Agent generates suggestions | Returns name, description, price estimate, category |
| 5 | Frontend auto-fills form | JavaScript populates form fields with AI suggestions |

### API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/admin/analyze-category` | POST | Analyze image + partial data → suggest category fields |
| `/api/admin/analyze-product` | POST | Analyze image + partial data → suggest product fields |
| `/api/admin/generate-description` | POST | Generate rich description from name/image |

### Category Form Fields (Auto-fill targets)

| Field | Source | AI Action |
|-------|--------|-----------|
| `name` | Image analysis | Suggest category name from image |
| `slug` | Generated from name | Auto-generate slug |
| `description` | Image + name | Generate SEO-friendly description |
| `icon` | Admin uploads | This triggers the analysis |

### Product Form Fields (Auto-fill targets)

| Field | Source | AI Action |
|-------|--------|-----------|
| `name` | Image analysis | Suggest product name from image |
| `description` | Image + name | Generate detailed product description |
| `price` | Image + category context | Suggest price based on similar products in DB |
| `discount_price` | Price analysis | Suggest discount (e.g., 10-15% off) |
| `category_id` | Image analysis | Match to existing category |
| `available_qty` | Default | Suggest default quantity |

---

## Agent 2: Sales Chatbot 💬

### Purpose
Customer-facing chat widget. User describes what they want → Agent searches the MySQL database → Returns matching/similar products.

### How It Works

| Step | Action | Details |
|------|--------|---------|
| 1 | User types in chat | "I want organic green tea" |
| 2 | Frontend sends message | `POST /api/chat/message` |
| 3 | Agent interprets query | Extracts keywords, intent, category hints |
| 4 | Agent searches database | Queries products table with fuzzy matching |
| 5 | Agent formats response | Returns product cards with images, prices, links |

### API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/chat/message` | POST | Send user message → Get product recommendations |
| `/api/chat/history` | GET | Get conversation history for a session |

### Database Queries (Tools)

The sales agent will have tools to:
1. **Search products by keyword** - `LIKE` queries on name/description
2. **Filter by category** - Match user intent to categories
3. **Get similar products** - Based on category + price range
4. **Get product details** - Full product info with images and reviews

---

## 🔧 Technology Stack

| Component | Technology | Version |
|-----------|-----------|---------|
| AI Framework | CrewAI | Latest |
| LLM | Ollama + Qwen3 | 8B param |
| API Server | FastAPI | Latest |
| Database | MySQL | (existing `ecom` DB) |
| DB Connector | PyMySQL + SQLAlchemy | Latest |
| Image Processing | Pillow + base64 | Latest |
| Python | Python | 3.11+ |

---

## 📋 Implementation Phases

### Phase 1: Foundation Setup
- [x] Analyze existing Laravel project structure
- [ ] Create Python project with dependencies
- [ ] Set up Ollama with Qwen3 8B model
- [ ] Create FastAPI server skeleton
- [ ] Set up MySQL database connection
- [ ] Configure CORS for Laravel ↔ Python communication

### Phase 2: Admin Agent
- [ ] Build image analysis tool (base64 → Qwen3)
- [ ] Build category suggestion task
- [ ] Build product suggestion task  
- [ ] Build description generator task
- [ ] Create CrewAI crew with admin agents
- [ ] Create API endpoints for admin agent
- [ ] Test with sample images

### Phase 3: Sales Agent
- [ ] Build database search tools (SQLAlchemy queries)
- [ ] Build product recommendation task
- [ ] Build conversation management
- [ ] Create CrewAI crew with sales agent
- [ ] Create API endpoints for chat
- [ ] Test with sample queries

### Phase 4: Laravel Integration
- [ ] Add AJAX calls to category create form
- [ ] Add AJAX calls to product create form
- [ ] Build chat widget component for user frontend
- [ ] Style chat widget to match existing theme
- [ ] End-to-end testing

---

## 🗄️ Database Schema Reference (from existing Laravel app)

### Categories Table
```sql
categories(id, name, slug, description, icon, is_active, created_by, timestamps)
```

### Products Table
```sql
products(id, name, description, price, discount_price, image, is_active, 
         category_id, created_by, is_stock_available, available_qty,
         is_sell_as_a_single_item, timestamps)
```

### Product Images Table
```sql
product_images(id, product_id, image_path, timestamps)
```

---

> [!IMPORTANT]
> **Prerequisites**: Ollama must be installed and the Qwen3 8B model pulled before running:
> ```bash
> ollama pull qwen3:8b
> ```

> [!NOTE]
> The Python AI service runs independently on **port 8080** and communicates with the Laravel app via REST API. No changes to the Laravel backend are needed — only frontend JavaScript additions.
