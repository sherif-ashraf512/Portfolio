/* One small client for the Laravel API (../back). Set VITE_API_URL at build time. */

export const API_URL = ((import.meta.env.VITE_API_URL as string | undefined) ?? "http://localhost:8000/api/v1").replace(/\/$/, "");

export type Bilingual = { ar: string; en: string };

export type Project = {
  slug: string;
  title: string;
  kind: { key: string; order: number } & Bilingual;
  summary: Bilingual;
  stack: string[];
  url: string | null;
  image: string | null;     // 1600x1000 WebP
  image_md: string | null;  // 960x600 WebP (null for pictures uploaded before this size existed)
  image_sm: string | null;  // 640x400 WebP
  is_featured: boolean;
};
export const IMG_FULL = { w: 1600, h: 1000 } as const;
export const IMG_MD = { w: 960, h: 600 } as const;
export const IMG_SM = { w: 640, h: 400 } as const;

/** One row of the dashboard list (light); the edit form loads the full AdminProject. */
export type AdminProjectRow = {
  id: number;
  slug: string;
  title: string;
  kind_id: number;
  kind: Bilingual;
  stack: string[];
  url: string | null;
  image_sm: string | null;
  is_featured: boolean;
  is_published: boolean;
  sort_order: number;
};

export type UseCase = { actor: Bilingual; items: { ar: string[]; en: string[] } };
export type Diagram = { title: Bilingual; code: string | null; image: string | null; width: number | null; height: number | null; file?: string | null };
/** One project with its case study (GET /projects/{slug}). */
export type ProjectDetail = Project & {
  role: Bilingual | null;
  timeline: Bilingual | null;
  challenge: Bilingual | null;
  solution: Bilingual | null;
  use_cases: UseCase[];
  diagrams: Diagram[];
};

export type AdminProject = ProjectDetail & {
  id: number;
  kind_id: number;
  is_published: boolean;
  sort_order: number;
};

export type ContactStatus = "new" | "read" | "replied" | "spam";
export type Contact = {
  id: number;
  name: string;
  email: string;
  whatsapp: string | null;
  message: string;
  read_notified_at: string | null;
  status: ContactStatus;
  locale: string | null;
  created_at: string;
};

export type PageMeta = { current_page: number; last_page: number; per_page: number; total: number };
export type Page<T> = { data: T[]; meta: PageMeta };

export class ApiError extends Error {
  status: number;
  errors?: Record<string, string[]>;
  constructor(status: number, message: string, errors?: Record<string, string[]>) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
}

const TOKEN_KEY = "admin_token";
export const token = {
  get: () => { try { return localStorage.getItem(TOKEN_KEY); } catch { return null; } },
  set: (v: string) => { try { localStorage.setItem(TOKEN_KEY, v); } catch { /* ignore */ } },
  clear: () => { try { localStorage.removeItem(TOKEN_KEY); } catch { /* ignore */ } },
};

type Opts = { method?: string; body?: unknown; auth?: boolean; signal?: AbortSignal; lang?: string };

async function request<T>(path: string, { method = "GET", body, auth, signal, lang }: Opts = {}): Promise<T> {
  const headers: Record<string, string> = { Accept: "application/json" };
  if (lang) headers["Accept-Language"] = lang;
  if (auth) {
    const tk = token.get();
    if (tk) headers.Authorization = `Bearer ${tk}`;
  }
  const isForm = body instanceof FormData;
  if (body !== undefined && !isForm) headers["Content-Type"] = "application/json";

  let res: Response;
  try {
    // owner requests must never come from the browser cache (public ones rely on ETag revalidation)
    res = await fetch(`${API_URL}${path}`, { method, headers, signal, cache: auth ? "no-store" : "default", body: isForm ? body : body !== undefined ? JSON.stringify(body) : undefined });
  } catch (e) {
    if ((e as Error).name === "AbortError") throw e;
    throw new ApiError(0, "network");
  }

  if (res.status === 204) return undefined as T;
  const json = await res.json().catch(() => ({}));
  if (!res.ok) {
    if (res.status === 401 && auth) { token.clear(); window.dispatchEvent(new Event("admin:signed-out")); }
    throw new ApiError(res.status, json.message ?? "error", json.errors);
  }
  return json as T;
}

/* ---- public ---- */
/** One page of published projects. The server's default page size applies (PORTFOLIO_PUBLIC_PER_PAGE). */
export const listProjectsPage = (page: number, signal?: AbortSignal) =>
  request<Page<Project>>(`/projects?page=${page}`, { signal });

export const getProject = (slug: string, signal?: AbortSignal) =>
  request<{ data: ProjectDetail }>(`/projects/${encodeURIComponent(slug)}`, { signal }).then((r) => r.data);

export const sendContact = (data: { name: string; email: string; whatsapp: string; message: string }, lang: string) =>
  request<{ message: string }>("/contact", { method: "POST", body: data, lang });

/* ---- owner ---- */
export const login = (email: string, password: string) =>
  request<{ data: { token: string; user: { name: string; email: string } } }>("/auth/login", { method: "POST", body: { email, password } });
export const me = () => request<{ data: { name: string; email: string } }>("/auth/me", { auth: true });
export const logout = () => request<{ message: string }>("/auth/logout", { method: "POST", auth: true });

export type ListQuery = { page: number; perPage: number };
export const adminProjects = ({ page, perPage, kindId }: ListQuery & { kindId?: number }) =>
  request<Page<AdminProjectRow>>(`/admin/projects?page=${page}&per_page=${perPage}${kindId ? `&kind_id=${kindId}` : ""}`, { auth: true });
export const adminProject = (slug: string) => request<{ data: AdminProject }>(`/admin/projects/${slug}`, { auth: true }).then((r) => r.data);
export const saveProject = (form: FormData, slug?: string) => {
  if (slug) form.append("_method", "PUT"); // multipart can't ride a real PUT
  return request<{ data: AdminProject }>(slug ? `/admin/projects/${slug}` : "/admin/projects", { method: "POST", body: form, auth: true });
};
export const deleteProject = (slug: string) => request<void>(`/admin/projects/${slug}`, { method: "DELETE", auth: true });

export const adminContacts = ({ page, perPage, status }: ListQuery & { status?: ContactStatus }) =>
  request<Page<Contact>>(`/admin/contacts?page=${page}&per_page=${perPage}${status ? `&status=${status}` : ""}`, { auth: true });
export const setContactStatus = (id: number, status: ContactStatus) =>
  request<{ data: Contact }>(`/admin/contacts/${id}`, { method: "PATCH", body: { status }, auth: true });
export const deleteContact = (id: number) => request<void>(`/admin/contacts/${id}`, { method: "DELETE", auth: true });

/* ---- public settings: contact email, WhatsApp, social links ---- */
export type Social = { platform: string; url: string };
export type Settings = { email: string | null; whatsapp: string | null; socials: Social[]; cv?: { size: number; updated_at: string } | null };

/* ---- CV: public file + owner upload ---- */
export const cvUrl = (download = false) => `${API_URL}/cv${download ? "?download=1" : ""}`;
export type CvInfo = { name: string; size: number; updated_at: string };
export const adminCv = () => request<{ data: CvInfo | null }>("/admin/cv", { auth: true }).then((r) => r.data);
export const uploadCv = (file: File) => {
  const form = new FormData();
  form.append("cv", file);
  return request<{ data: CvInfo }>("/admin/cv", { method: "POST", body: form, auth: true }).then((r) => r.data);
};
export const deleteCv = () => request<void>("/admin/cv", { method: "DELETE", auth: true });
export const getSettings = (signal?: AbortSignal) => request<{ data: Settings }>("/settings", { signal }).then((r) => r.data);

/* ---- owner: kinds ---- */
export type Kind = { id: number; slug: string; name: Bilingual; sort_order: number; projects_count?: number; published_count?: number };
export const adminKinds = () => request<{ data: Kind[] }>("/admin/kinds", { auth: true }).then((r) => r.data);
export const createKind = (name: Bilingual, sort_order: number) =>
  request<{ data: Kind }>("/admin/kinds", { method: "POST", body: { name, sort_order }, auth: true });
export const updateKind = (id: number, name: Bilingual, sort_order: number) =>
  request<{ data: Kind }>(`/admin/kinds/${id}`, { method: "PUT", body: { name, sort_order }, auth: true });
export const deleteKind = (id: number) => request<void>(`/admin/kinds/${id}`, { method: "DELETE", auth: true });

/* ---- owner: settings, profile, stats ---- */
export const adminSettings = () => request<{ data: Settings }>("/admin/settings", { auth: true }).then((r) => r.data);
export const saveSettings = (body: Settings) => request<{ data: Settings }>("/admin/settings", { method: "PUT", body, auth: true }).then((r) => r.data);
export type Profile = { name: string; email: string };
export const updateProfile = (body: Record<string, string>) =>
  request<{ data: Profile }>("/admin/profile", { method: "PUT", body, auth: true }).then((r) => r.data);
export type Stats = { projects: number; published: number; messages: number; messages_new: number; recent_messages?: Contact[] };
/** The sidebar badge polls without `recent`; the overview asks for the latest messages too. */
export const adminStats = (recent = false) => request<{ data: Stats }>(`/admin/stats${recent ? "?recent=1" : ""}`, { auth: true }).then((r) => r.data);
