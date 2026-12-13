// ============================================================
//  VTech Products — API client
//  Uses the same BASE_URL / REST_MODE logic as wordpress.js
// ============================================================


const RAW_BASE = (import.meta.env.VITE_WP_API_URL || "").replace(/\/+$/, "").replace(/\/wp-json$/, "");
const BASE_URL = import.meta.env.DEV && RAW_BASE ? "/wp-proxy" : RAW_BASE;
const REST_MODE = String(import.meta.env.VITE_WP_REST_MODE || "query").toLowerCase();
const USE_QUERY = REST_MODE !== "path";

function restUrl(route, params = {}) {
  const fullBase = BASE_URL.startsWith("/")
    ? `${window.location.origin}${BASE_URL}`
    : BASE_URL;

  const url = USE_QUERY
    ? new URL(`${fullBase}/`)
    : new URL(`${fullBase}/wp-json${route}`);

  if (USE_QUERY) url.searchParams.set("rest_route", route);

  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null) url.searchParams.set(k, String(v));
  });

  return url.toString();
}

/** Auth token stored in localStorage */
const TOKEN_KEY = "vtprod_token";
const USER_KEY  = "vtprod_user";

export const auth = {
  getToken: ()  => localStorage.getItem(TOKEN_KEY) || "",
  getUser:  ()  => { try { return JSON.parse(localStorage.getItem(USER_KEY) || "null"); } catch { return null; } },
  setSession: (token, user) => {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
  },
  clearSession: () => {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
  },
  isLoggedIn: () => Boolean(localStorage.getItem(TOKEN_KEY)),
};

/** Generic request helper */
async function request(route, { method = "GET", body, params, auth: withAuth = false } = {}) {
  const url = restUrl(route, params);

  const headers = { Accept: "application/json" };
  if (withAuth) headers["Authorization"] = `Bearer ${auth.getToken()}`;
  if (body && !(body instanceof FormData)) headers["Content-Type"] = "application/json";

  const res = await fetch(url, {
    method,
    headers,
    body: body ? (body instanceof FormData ? body : JSON.stringify(body)) : undefined,
    cache: "no-store",
  });

  let data;
  try { data = await res.json(); } catch { data = {}; }

  if (!res.ok) {
    const msg = data?.message || `API error ${res.status}`;
    throw new Error(msg);
  }

  return data;
}

// ── Products ────────────────────────────────────────────────

export function getProducts() {
  return request("/vtech/v1/products");
}

export function getProduct(id) {
  return request(`/vtech/v1/products/${id}`);
}

// ── Auth ────────────────────────────────────────────────────

export async function register(payload) {
  const data = await request("/vtech/v1/products/register", {
    method: "POST",
    body: payload,
  });
  if (data.token) auth.setSession(data.token, data.user);
  return data;
}

export async function login(email, password) {
  const data = await request("/vtech/v1/products/login", {
    method: "POST",
    body: { email, password },
  });
  if (data.token) auth.setSession(data.token, data.user);
  return data;
}

export function logout() {
  auth.clearSession();
}

export function getMe() {
  return request("/vtech/v1/products/me", { auth: true });
}

// ── Dashboard ───────────────────────────────────────────────

export function getDashboard() {
  return request("/vtech/v1/products/dashboard", { auth: true });
}

// ── Payment ─────────────────────────────────────────────────

export function createRazorpayOrder(payload) {
  return request("/vtech/v1/products/create-order", {
    method: "POST",
    body: payload,
  });
}

export function verifyPayment(payload) {
  return request("/vtech/v1/products/verify-payment", {
    method: "POST",
    body: payload,
  });
}

// ── Download ────────────────────────────────────────────────

export function getDownloadUrl(licenseId) {
  return request(`/vtech/v1/products/download/${licenseId}`, { auth: true });
}

export default {
  getProducts,
  getProduct,
  register,
  login,
  logout,
  getMe,
  getDashboard,
  createRazorpayOrder,
  verifyPayment,
  getDownloadUrl,
  auth,
};
