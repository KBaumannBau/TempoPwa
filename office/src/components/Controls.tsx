// Shared building blocks of the office pages (TempoVibe src/components/Pc.tsx: Pill, Pk, useToast, Reiter,
// herunterladen, Aufklapper, Zaehler, InfoKnopf, ZuErledigen). Colours, radii and font sizes only through the CSS
// variables in styles.css.

import { useCallback, useEffect, useRef, useState, type ReactNode } from 'react';
import { NavLink } from 'react-router';

export type StatusColor = 'green' | 'orange' | 'red' | 'blue';

/** Small status label */
export function Pill({ color, children }: { color?: StatusColor | 'proposal'; children: ReactNode }) {
  return <span className={`pill ${color ?? ''}`}>{children}</span>;
}

/** Button of the office pages; "disabled" stays focusable and says so (aria-disabled) */
export function Button({ color = '', small, disabled, onClick, children, title }: {
  color?: 'blue' | 'green' | 'red' | '';
  small?: boolean;
  disabled?: boolean;
  onClick: () => void;
  children: ReactNode;
  title?: string;
}) {
  return (
    <button type="button" title={title} className={`pk ${color}${small ? ' small' : ''}`} aria-disabled={disabled ? 'true' : undefined} onClick={() => !disabled && onClick()}>
      {children}
    </button>
  );
}

/** Short feedback at the top, disappears after a few seconds */
export function useToast(): [ReactNode, (text: string, color?: StatusColor) => void] {
  const [toast, setToast] = useState<{ text: string; color: StatusColor } | null>(null);
  useEffect(() => {
    if (!toast) return;
    const timer = window.setTimeout(() => setToast(null), 6000);
    return () => window.clearTimeout(timer);
  }, [toast]);
  const element = toast ? (
    <div role="status" className={`message ${toast.color}`} style={{ display: 'flex', justifyContent: 'space-between', gap: 12 }}>
      <span>{toast.text}</span>
      <button type="button" className="link" onClick={() => setToast(null)} aria-label="Schließen">×</button>
    </div>
  ) : null;
  // Stable, so that hooks and effects that depend on it do not run again on every render
  const show = useCallback((text: string, color: StatusColor = 'green') => setToast({ text, color }), []);
  return [element, show];
}

/** Switch between views of one page (not addresses: those are the tabs of the menu entry) */
export function Tabs<T extends string>({ value, onChange, options, label }: { value: T; onChange: (value: T) => void; options: { value: T; text: ReactNode }[]; label: string }) {
  return (
    <div className="tabs" role="group" aria-label={label}>
      {options.map((o) => <button key={o.value} type="button" aria-pressed={value === o.value} onClick={() => onChange(o.value)}>{o.text}</button>)}
    </div>
  );
}

/** Save a file (export) */
export function download(name: string, content: string | Blob, type = 'text/plain;charset=utf-8'): boolean {
  try {
    const url = URL.createObjectURL(content instanceof Blob ? content : new Blob([content], { type }));
    const a = document.createElement('a');
    a.href = url;
    a.download = name;
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 2000);
    return true;
  } catch {
    return false;
  }
}

/** Hours with one decimal, German: 7,5 h */
export const hours = (h: number) => `${(Math.round(h * 10) / 10).toLocaleString('de-DE', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} h`;

/** Button with a panel that opens (counter, info, more settings). Closes with Esc or a click outside. */
export function Popover({ button, title, className = '', wide, right, children }: { button: ReactNode; title: string; className?: string; wide?: boolean; right?: boolean; children: ReactNode }) {
  const [open, setOpen] = useState(false);
  const ref = useRef<HTMLDivElement>(null);
  useEffect(() => {
    if (!open) return;
    const outside = (e: Event) => { if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false); };
    const escape = (e: KeyboardEvent) => { if (e.key === 'Escape') setOpen(false); };
    document.addEventListener('pointerdown', outside);
    document.addEventListener('keydown', escape);
    return () => { document.removeEventListener('pointerdown', outside); document.removeEventListener('keydown', escape); };
  }, [open]);
  return (
    <div className="popover" ref={ref}>
      <button type="button" className={`pk small ${className}`} aria-expanded={open} aria-label={title} title={title} onClick={() => setOpen(!open)}>{button}</button>
      {open && <div className={`popover-panel${wide ? ' wide' : ''}${right ? ' right' : ''}`} role="dialog" aria-label={title}>{children}</div>}
    </div>
  );
}

/** Counter button: number with a short text, opens the details. Without a number it does not appear. */
export function Counter({ count, text, color = 'orange', right, children }: { count: number; text: string; color?: 'red' | 'orange' | 'blue' | 'grey'; right?: boolean; children: ReactNode }) {
  if (!count) return null;
  return <Popover title={`${text}: ${count}`} className={`counter cc-${color}`} wide right={right} button={<><span className="counter-number">{count}</span> {text}</>}>{children}</Popover>;
}

/** ⓘ button for explanations that need not be visible all the time */
export function InfoButton({ title = 'Erklärung', right = true, children }: { title?: string; right?: boolean; children: ReactNode }) {
  return <Popover title={title} className="info-button" wide right={right} button={<span aria-hidden="true">ⓘ</span>}>{children}</Popover>;
}

export interface Task {
  kind: string;
  count: number;
  text: string;
  sub?: string;
  path: string;
  warn?: boolean;
  info?: boolean;
}

/** Work basket at the top of the start page of the role: open tasks with a jump to the right page */
export function TaskList({ tasks }: { tasks: Task[] }) {
  return (
    <section className="to-do" aria-label="Zu erledigen">
      <h2>Zu erledigen</h2>
      {tasks.length === 0 ? <p className="quiet">Nichts zu erledigen.</p> : (
        <ul>
          {tasks.map((t, i) => (
            <li key={t.kind + i}>
              <NavLink to={t.path} className={t.info ? 'info' : t.warn ? 'warn' : ''}>
                <span className="counter-number" aria-hidden="true">{t.info ? 'i' : t.count}</span>
                <span className="what">{t.text}{t.sub ? <span className="quiet"> · {t.sub}</span> : null}</span>
                <span aria-hidden="true">›</span>
              </NavLink>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
