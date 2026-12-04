import { useEffect, useState, type FormEvent } from "react";
import { ApiError, saveProject, type AdminProject, type Kind } from "../lib/api";
import { usePrefs } from "../theme/prefs";
import { useA } from "./strings";
import { Icon } from "./icons";
import { Field, PageHead, Switch, fieldErrors, firstError } from "./ui";
import { Select } from "./Select";
import { DiagramFields, UseCaseFields, appendCaseStudy, caseRows, checkRows, diagramRows } from "./CaseStudyFields";

const MAX_BYTES = 8 * 1024 * 1024;

type Props = { project: AdminProject | null; kinds: Kind[]; goKinds: () => void; onClose: () => void; onSaved: () => void };

/* Create / edit a project. Sent as multipart so the cover image can ride along;
   the server converts it to WebP (1600x1000, 960x600 + 640x400) before saving. */
export function ProjectForm({ project, kinds, goKinds, onClose, onSaved }: Props) {
  const a = useA();
  const { lang, theme } = usePrefs();
  const [busy, setBusy] = useState(false);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [banner, setBanner] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const [preview, setPreview] = useState<string | null>(null);
  const [cases, setCases] = useState(() => caseRows(project));
  const [diagrams, setDiagrams] = useState(() => diagramRows(project));

  useEffect(() => {
    if (!file) { setPreview(null); return; }
    const url = URL.createObjectURL(file);
    setPreview(url);
    return () => URL.revokeObjectURL(url);
  }, [file]);

  async function submit(e: FormEvent<HTMLFormElement>) {
    e.preventDefault();
    setBanner(""); setErrors({});
    if (file && file.size > MAX_BYTES) { setErrors({ image: [a("img_big")] }); return; }
    // the server takes about 10MB per save, all pictures together
    const total = (file?.size ?? 0) + diagrams.reduce((sum, d) => sum + (d.upload?.size ?? 0), 0);
    if (total > 9.5 * 1024 * 1024) { setBanner(a("save_big")); return; }

    const d = new FormData(e.currentTarget); // read now: the form event is gone after an await
    setBusy(true);
    try {
      const checked = await checkRows(diagrams, theme);
      if (checked.some((r) => r.problem)) {
        setDiagrams(checked); setBanner(a("f_code_blocked")); setBusy(false);
        requestAnimationFrame(() => document.querySelector(".ad-problem")?.scrollIntoView({ block: "center" }));
        return;
      }
    } catch {
      setBanner(a("f_code_load")); setBusy(false);
      return;
    }

    const body = new FormData();
    const text = (k: string) => String(d.get(k) ?? "").trim();
    body.append("title", text("title"));
    body.append("kind_id", text("kind_id"));
    body.append("summary[ar]", text("sum_ar"));
    body.append("summary[en]", text("sum_en"));
    body.append("stack", text("stack"));
    body.append("url", text("url"));
    body.append("sort_order", text("sort_order") || "0");
    body.append("is_featured", d.get("is_featured") ? "1" : "0");
    body.append("is_published", d.get("is_published") ? "1" : "0");
    if (d.get("remove_image")) body.append("remove_image", "1");
    if (file) body.append("image", file);
    for (const k of ["role", "timeline", "challenge", "solution"]) {
      body.append(`${k}[ar]`, text(`${k}_ar`));
      body.append(`${k}[en]`, text(`${k}_en`));
    }
    appendCaseStudy(body, cases, diagrams);

    try {
      await saveProject(body, project?.slug);
      onSaved();
    } catch (x) {
      const fe = fieldErrors(x);
      if (Object.keys(fe).length) { setErrors(fe); setBanner(a("fix_errors")); }
      else setBanner(x instanceof ApiError ? x.message : a("net_err"));
      setBusy(false);
    }
  }

  const err = (...k: string[]) => firstError(errors, ...k);
  const shown = preview ?? project?.image_sm ?? null;

  return (
    <>
      <PageHead title={project ? `${a("edit")}: ${project.title}` : a("new_project")}>
        <button type="button" className="ad-btn" onClick={onClose}>{a("cancel")}</button>
      </PageHead>

      <form className="ad-card ad-form" onSubmit={submit}>
        <Field label={a("f_title")} error={err("title")}>
          <input name="title" defaultValue={project?.title} required />
        </Field>

        <Field label={a("f_kind")} error={err("kind_id")} group>
          <Select
            name="kind_id" required label={a("f_kind")} placeholder={a("f_kind_pick")}
            defaultValue={project ? String(project.kind_id) : ""}
            options={kinds.map((k) => ({ value: String(k.id), label: k.name[lang] }))}
          />
        </Field>
        <button type="button" className="ad-link ad-link--inline" onClick={goKinds}>{a("f_kind_manage")} →</button>

        <div className="ad-2">
          <Field label={a("f_sum_ar")} error={err("summary.ar", "summary")}>
            <textarea name="sum_ar" rows={3} defaultValue={project?.summary.ar} required />
          </Field>
          <Field label={a("f_sum_en")} error={err("summary.en")}>
            <textarea name="sum_en" rows={3} dir="ltr" defaultValue={project?.summary.en} required />
          </Field>
        </div>

        <div className="ad-2">
          <Field label={a("f_stack")} error={err("stack", "stack.0")}>
            <input name="stack" dir="ltr" placeholder={a("f_stack_hint")} defaultValue={project?.stack.join(", ")} required />
          </Field>
          <Field label={a("f_url")} error={err("url")}>
            <input name="url" type="url" dir="ltr" placeholder="https://" defaultValue={project?.url ?? ""} />
          </Field>
        </div>

        <div className="ad-f" data-invalid={err("image") ? "" : undefined}>
          <span className="ad-f__l">{a("f_image")}</span>
          <div className="ad-drop">
            {shown
              ? <img className="ad-preview" src={shown} alt="" width={320} height={200} />
              : <span className="ad-preview ad-preview--none"><Icon name="image" size={28} /></span>}
            <div className="ad-drop__side">
              <label className="ad-btn">
                <Icon name="image" /> {a("f_image_pick")}
                <input type="file" hidden accept="image/jpeg,image/png,image/webp" onChange={(e) => setFile(e.target.files?.[0] ?? null)} />
              </label>
              {file && <small className="ad-muted" dir="ltr">{file.name}</small>}
              <small className="ad-muted">{a("f_image_hint")}</small>
              {project?.image && <Switch label={a("f_remove_img")} name="remove_image" />}
            </div>
          </div>
          {err("image") && <em className="ad-err">{err("image")}</em>}
        </div>

        {(["role", "timeline"] as const).map((k) => (
          <div className="ad-2" key={k}>
            <Field label={a(`f_${k}_ar`)} error={err(`${k}.ar`, k)}>
              <input name={`${k}_ar`} maxLength={120} placeholder={a("f_role_hint")} defaultValue={project?.[k]?.ar ?? ""} />
            </Field>
            <Field label={a(`f_${k}_en`)} error={err(`${k}.en`)}>
              <input name={`${k}_en`} dir="ltr" maxLength={120} defaultValue={project?.[k]?.en ?? ""} />
            </Field>
          </div>
        ))}

        {(["challenge", "solution"] as const).map((k) => (
          <div className="ad-2" key={k}>
            <Field label={a(`f_${k}_ar`)} error={err(`${k}.ar`, k)}>
              <textarea name={`${k}_ar`} rows={4} maxLength={3000} defaultValue={project?.[k]?.ar ?? ""} />
            </Field>
            <Field label={a(`f_${k}_en`)} error={err(`${k}.en`)}>
              <textarea name={`${k}_en`} rows={4} dir="ltr" maxLength={3000} defaultValue={project?.[k]?.en ?? ""} />
            </Field>
          </div>
        ))}

        <UseCaseFields rows={cases} set={setCases} errors={errors} />
        <DiagramFields rows={diagrams} set={setDiagrams} errors={errors} />

        <div className="ad-2">
          <div className="ad-stack">
            <Switch label={a("f_published")} name="is_published" defaultChecked={project?.is_published ?? true} />
            <Switch label={a("f_featured")} name="is_featured" defaultChecked={project?.is_featured ?? false} />
          </div>
          <Field label={a("f_order")} error={err("sort_order")}>
            <input name="sort_order" type="number" min={0} dir="ltr" defaultValue={project?.sort_order ?? 0} />
          </Field>
        </div>

        {banner && <p className="ad-err" role="alert">{banner}</p>}
        <div className="ad-row">
          <button className="ad-btn ad-btn--solid" disabled={busy}>{busy ? a("saving") : a("save")}</button>
        </div>
      </form>
    </>
  );
}
