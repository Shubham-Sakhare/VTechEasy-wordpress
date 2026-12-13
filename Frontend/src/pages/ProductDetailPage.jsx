import { useState, useEffect } from "react";
import { useParams, useNavigate, Link } from "react-router-dom";
import { getProduct } from "../api/products.js";
import { auth } from "../api/products.js";
import BuyModal from "../components/products/BuyModal.jsx";
import {
  FiShoppingCart, FiDownload, FiMonitor, FiZap,
  FiTag, FiStar, FiCheckCircle, FiArrowLeft, FiLock,
  FiPackage, FiImage
} from "react-icons/fi";

export default function ProductDetailPage() {
  const { id }             = useParams();
  const navigate           = useNavigate();
  const [product, setProduct]   = useState(null);
  const [loading, setLoading]   = useState(true);
  const [error, setError]       = useState("");
  const [showBuy, setShowBuy]   = useState(false);
  const [activeImg, setActiveImg] = useState(null);

  useEffect(() => {
    getProduct(id)
      .then(p => { setProduct(p); setActiveImg(p.thumbnail || null); })
      .catch(() => setError("Product not found."))
      .finally(() => setLoading(false));
  }, [id]);

  if (loading) return (
    <div className="flex min-h-[60vh] items-center justify-center">
      <div className="relative h-14 w-14">
        <div className="absolute inset-0 rounded-full border-2 border-brand-blue/20" />
        <div className="absolute inset-0 animate-spin rounded-full border-2 border-transparent border-t-brand-blue" />
      </div>
    </div>
  );

  if (error || !product) return (
    <div className="container-x py-24 text-center">
      <p className="text-red-400 text-lg">{error || "Product not found."}</p>
      <Link to="/products" className="mt-6 inline-flex items-center gap-2 text-brand-purple hover:underline">
        <FiArrowLeft size={14} /> Back to Products
      </Link>
    </div>
  );

  const price     = product.sale_price ?? product.price;
  const hasDiscount = product.sale_price !== null && product.sale_price !== undefined;
  const allImages = [product.thumbnail, ...(product.screenshots || []), ...(product.gallery || [])].filter(Boolean);
  const uniqueImages = [...new Set(allImages)];

  return (
    <>
      <div className="container-x py-16">
        {/* Breadcrumb */}
        <nav className="mb-8 flex items-center gap-2 text-sm text-muted">
          <Link to="/products" className="hover:text-white flex items-center gap-1">
            <FiArrowLeft size={13} /> Products
          </Link>
          <span>/</span>
          <span className="text-white truncate max-w-xs">{product.title}</span>
        </nav>

        <div className="grid gap-10 lg:grid-cols-2">
          {/* ── Left: Images ── */}
          <div className="space-y-4">
            {/* Main image */}
            <div className="overflow-hidden rounded-2xl border border-line bg-ink-700 aspect-video flex items-center justify-center">
              {activeImg ? (
                <img src={activeImg} alt={product.title} className="h-full w-full object-cover" />
              ) : (
                <div className="flex flex-col items-center gap-3 text-muted opacity-30">
                  <FiPackage size={64} />
                  <span className="text-sm">No image</span>
                </div>
              )}
            </div>
            {/* Thumbnails */}
            {uniqueImages.length > 1 && (
              <div className="flex gap-3 overflow-x-auto pb-1">
                {uniqueImages.map((img, i) => (
                  <button
                    key={i}
                    onClick={() => setActiveImg(img)}
                    className={`h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2 transition-all ${
                      activeImg === img ? "border-brand-purple" : "border-line hover:border-brand-purple/50"
                    }`}
                  >
                    <img src={img} alt="" className="h-full w-full object-cover" />
                  </button>
                ))}
              </div>
            )}
          </div>

          {/* ── Right: Info + Buy ── */}
          <div className="flex flex-col">
            {/* Badge + Category */}
            <div className="flex flex-wrap items-center gap-2 mb-3">
              {product.badge && (
                <span className="rounded-full bg-brand-purple px-3 py-1 text-xs font-bold text-white">
                  {product.badge}
                </span>
              )}
              {product.category && (
                <span className="flex items-center gap-1 text-xs text-muted">
                  <FiTag size={11} /> {product.category}
                </span>
              )}
              {product.version && (
                <span className="flex items-center gap-1 text-xs text-muted">
                  <FiZap size={11} /> v{product.version}
                </span>
              )}
              {product.platform && (
                <span className="flex items-center gap-1 text-xs text-muted">
                  <FiMonitor size={11} /> {product.platform}
                </span>
              )}
            </div>

            <h1 className="text-3xl font-bold text-white leading-tight">{product.title}</h1>

            {/* Price */}
            <div className="mt-4 flex items-end gap-3">
              <span className="text-4xl font-extrabold text-brand-purple">₹{price.toFixed(2)}</span>
              {hasDiscount && (
                <>
                  <span className="text-lg text-muted line-through">₹{product.price.toFixed(2)}</span>
                  <span className="rounded-full bg-green-500/20 px-2 py-0.5 text-xs font-bold text-green-400">
                    Save {Math.round((1 - price / product.price) * 100)}%
                  </span>
                </>
              )}
            </div>

            {/* License notice */}
            <div className="mt-4 flex items-start gap-2 rounded-xl border border-brand-purple/20 bg-brand-purple/5 p-4">
              <FiLock className="mt-0.5 shrink-0 text-brand-purple" size={15} />
              <p className="text-xs text-muted leading-relaxed">
                <span className="font-semibold text-white">Single-device license.</span>{" "}
                This software works on one device at a time. The license key will be emailed to you after purchase.
              </p>
            </div>

            {/* Buy button */}
            <button
              onClick={() => setShowBuy(true)}
              className="mt-6 flex items-center justify-center gap-2 rounded-xl bg-brand-purple px-6 py-3.5 text-base font-bold text-white shadow-lg shadow-brand-purple/30 transition-all hover:bg-brand-purple/90 hover:shadow-brand-purple/50 active:scale-95"
            >
              <FiShoppingCart size={18} />
              Buy Now — ₹{price.toFixed(2)}
            </button>

            {auth.isLoggedIn() && (
              <Link
                to="/dashboard"
                className="mt-3 flex items-center justify-center gap-2 rounded-xl border border-line px-6 py-2.5 text-sm text-muted transition-all hover:border-brand-purple/40 hover:text-white"
              >
                <FiDownload size={15} /> My Purchases &amp; Downloads
              </Link>
            )}

            {/* Key features */}
            {product.features?.length > 0 && (
              <div className="mt-8">
                <h3 className="text-sm font-semibold uppercase tracking-widest text-muted mb-3">Key Features</h3>
                <ul className="space-y-2">
                  {product.features.map((f, i) => (
                    <li key={i} className="flex items-start gap-2 text-sm text-white/80">
                      <FiCheckCircle className="mt-0.5 shrink-0 text-brand-purple" size={14} />
                      {f}
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </div>
        </div>

        {/* Description + Requirements */}
        <div className="mt-14 grid gap-8 lg:grid-cols-3">
          <div className="lg:col-span-2">
            <h2 className="text-xl font-bold text-white mb-4">About this Product</h2>
            {product.description ? (
              <div
                className="prose prose-invert prose-sm max-w-none text-muted leading-relaxed"
                dangerouslySetInnerHTML={{ __html: product.description }}
              />
            ) : (
              <p className="text-muted">No description provided.</p>
            )}
          </div>

          {product.requirements && (
            <div className="rounded-2xl border border-line bg-card p-6">
              <h3 className="text-base font-bold text-white mb-3">System Requirements</h3>
              <pre className="whitespace-pre-wrap text-xs text-muted font-sans leading-relaxed">{product.requirements}</pre>
            </div>
          )}
        </div>

        {/* Screenshots */}
        {product.screenshots?.length > 0 && (
          <div className="mt-14">
            <h2 className="text-xl font-bold text-white mb-5 flex items-center gap-2">
              <FiImage size={18} className="text-brand-purple" /> Screenshots
            </h2>
            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
              {product.screenshots.map((src, i) => (
                <img
                  key={i}
                  src={src}
                  alt={`Screenshot ${i + 1}`}
                  className="rounded-xl border border-line object-cover w-full aspect-video cursor-pointer hover:border-brand-purple/50 transition-all"
                  loading="lazy"
                  onClick={() => setActiveImg(src)}
                />
              ))}
            </div>
          </div>
        )}
      </div>

      {/* Buy Modal */}
      {showBuy && (
        <BuyModal
          product={product}
          onClose={() => setShowBuy(false)}
        />
      )}
    </>
  );
}
