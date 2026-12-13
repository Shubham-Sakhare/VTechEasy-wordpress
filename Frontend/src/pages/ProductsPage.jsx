import { useState, useEffect } from "react";
import { Link } from "react-router-dom";
import { getProducts } from "../api/products.js";
import {
  FiShoppingCart, FiStar, FiZap, FiPackage,
  FiMonitor, FiTag, FiChevronRight
} from "react-icons/fi";

export default function ProductsPage() {
  const [products, setProducts]   = useState([]);
  const [loading, setLoading]     = useState(true);
  const [error, setError]         = useState("");
  const [filter, setFilter]       = useState("all");

  useEffect(() => {
    getProducts()
      .then(setProducts)
      .catch(() => setError("Could not load products. Please try again."))
      .finally(() => setLoading(false));
  }, []);

  const categories = ["all", ...new Set(products.map(p => p.category).filter(Boolean))];
  const visible = filter === "all" ? products : products.filter(p => p.category === filter);

  return (
    <section className="container-x py-20">
      {/* Page heading */}
      <div className="mb-14 text-center">
        <span className="mb-3 inline-flex items-center gap-2 rounded-full border border-brand-purple/30 bg-brand-purple/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-widest text-brand-purple">
          <FiPackage size={13} /> Our Products
        </span>
        <h1 className="mt-3 text-4xl font-bold text-white md:text-5xl">
          Software, Plugins &amp; Apps
        </h1>
        <p className="mt-4 max-w-xl mx-auto text-muted text-base leading-relaxed">
          Professional tools built by VTechEasy. Buy once, get a lifetime license — works on one device.
        </p>
      </div>

      {/* Category filter */}
      {categories.length > 1 && (
        <div className="mb-10 flex flex-wrap justify-center gap-2">
          {categories.map(cat => (
            <button
              key={cat}
              onClick={() => setFilter(cat)}
              className={`rounded-full px-4 py-1.5 text-sm font-medium transition-all ${
                filter === cat
                  ? "bg-brand-purple text-white shadow-lg shadow-brand-purple/30"
                  : "border border-line text-muted hover:border-brand-purple/50 hover:text-white"
              }`}
            >
              {cat === "all" ? "All Products" : cat}
            </button>
          ))}
        </div>
      )}

      {/* Loading */}
      {loading && (
        <div className="flex justify-center py-24">
          <div className="relative h-14 w-14">
            <div className="absolute inset-0 rounded-full border-2 border-brand-blue/20" />
            <div className="absolute inset-0 animate-spin rounded-full border-2 border-transparent border-t-brand-blue" />
          </div>
        </div>
      )}

      {/* Error */}
      {error && (
        <p className="text-center text-red-400 py-16">{error}</p>
      )}

      {/* Empty */}
      {!loading && !error && visible.length === 0 && (
        <p className="text-center text-muted py-24">No products available yet. Check back soon!</p>
      )}

      {/* Product grid */}
      {!loading && !error && visible.length > 0 && (
        <div className="grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
          {visible.map(product => (
            <ProductCard key={product.id} product={product} />
          ))}
        </div>
      )}
    </section>
  );
}

function ProductCard({ product }) {
  const price     = product.sale_price ?? product.price;
  const hasDiscount = product.sale_price !== null && product.sale_price !== undefined;

  return (
    <article className="group relative flex flex-col overflow-hidden rounded-2xl border border-line bg-card transition-all duration-300 hover:-translate-y-1 hover:border-brand-purple/40 hover:shadow-xl hover:shadow-brand-purple/10">
      {/* Badge */}
      {product.badge && (
        <span className="absolute top-3 left-3 z-10 rounded-full bg-brand-purple px-3 py-1 text-xs font-bold text-white shadow">
          {product.badge}
        </span>
      )}

      {/* Thumbnail */}
      <div className="relative h-52 overflow-hidden bg-ink-700">
        {product.thumbnail ? (
          <img
            src={product.thumbnail}
            alt={product.title}
            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            loading="lazy"
          />
        ) : (
          <div className="flex h-full items-center justify-center text-muted">
            <FiPackage size={48} className="opacity-30" />
          </div>
        )}
        {/* Price pill overlay */}
        <div className="absolute bottom-3 right-3 flex flex-col items-end gap-1">
          {hasDiscount && (
            <span className="rounded-full bg-black/60 px-2 py-0.5 text-xs line-through text-muted backdrop-blur">
              ₹{product.price.toFixed(2)}
            </span>
          )}
          <span className={`rounded-full px-3 py-1 text-sm font-bold shadow backdrop-blur ${
            hasDiscount ? "bg-brand-purple text-white" : "bg-black/60 text-white"
          }`}>
            ₹{price.toFixed(2)}
          </span>
        </div>
      </div>

      {/* Content */}
      <div className="flex flex-1 flex-col p-5">
        {/* Meta */}
        <div className="mb-2 flex flex-wrap items-center gap-2 text-xs text-muted">
          {product.category && (
            <span className="flex items-center gap-1">
              <FiTag size={11} /> {product.category}
            </span>
          )}
          {product.version && (
            <span className="flex items-center gap-1">
              <FiZap size={11} /> v{product.version}
            </span>
          )}
          {product.platform && (
            <span className="flex items-center gap-1">
              <FiMonitor size={11} /> {product.platform}
            </span>
          )}
        </div>

        <h2 className="text-lg font-bold text-white leading-snug">{product.title}</h2>

        {product.excerpt && (
          <p className="mt-2 text-sm text-muted leading-relaxed line-clamp-3">{product.excerpt}</p>
        )}

        {/* Features preview */}
        {product.features?.length > 0 && (
          <ul className="mt-3 space-y-1">
            {product.features.slice(0, 3).map((f, i) => (
              <li key={i} className="flex items-start gap-2 text-xs text-muted">
                <FiStar className="mt-0.5 shrink-0 text-brand-purple" size={11} />
                {f}
              </li>
            ))}
            {product.features.length > 3 && (
              <li className="text-xs text-brand-purple/70">+{product.features.length - 3} more features</li>
            )}
          </ul>
        )}

        <div className="mt-auto pt-5">
          <Link
            to={`/products/${product.id}`}
            className="flex w-full items-center justify-center gap-2 rounded-xl bg-brand-purple px-5 py-2.5 text-sm font-semibold text-white transition-all hover:bg-brand-purple/90 hover:shadow-lg hover:shadow-brand-purple/30"
          >
            <FiShoppingCart size={15} />
            View &amp; Buy
            <FiChevronRight size={14} />
          </Link>
        </div>
      </div>
    </article>
  );
}
