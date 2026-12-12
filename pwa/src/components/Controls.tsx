// Shared building blocks of the screens, taken over from TempoVibe (src/components/Teile.tsx, Rahmen.tsx, screens/Zugang.tsx).
// Names: Knopf → Button, Fueller → Spacer, Seite → Page, Hinweis → Notice, LinkZeile → LinkRow, Weiter → Forward,
// Haken → Checkmark, Erledigt → Done, ZeitFeld → TimeField, Auswahl → Choice, PinFeld → PinPad, Zurueck → Back.
// ZuschlagInfo and BaustelleWahl come with the hours chain (they need allowances and sites from the API).
import { useEffect, useId, useState, type CSSProperties, type ReactNode } from 'react';
import { Link } from 'react-router';
import { tx } from '../i18n';
import type { MenuKey } from '../navigation';
import { IconBack, IconCheck, IconForward } from './Icons';
import { Menu } from './Menu';

/** Large button (60 px). `type="submit"` for forms (enter key, password managers). Disabled stays focusable. */
export function Button({ color = 'blue', size, disabled, onClick, type = 'button', children }: {
  color?: 'blue' | 'green' | 'outline' | 'outline-red' | 'red' | 'dark' | 'smoking';
  /** huge: 112 px (clock), medium: 52 px */
  size?: 'huge' | 'medium';
  disabled?: boolean; onClick?: () => void; type?: 'button' | 'submit'; children: ReactNode;
}) {
  return (
    <button
      type={type}
      className={`button ${color}${size ? ` ${size}` : ''}`}
      aria-disabled={disabled ? 'true' : undefined}
      onClick={(e) => { if (disabled) { e.preventDefault(); return; } onClick?.(); }}
    >
      {children}
    </button>
  );
}

/** Pushes the following buttons to the bottom */
export const Spacer = () => <span className="spacer" />;

/** Password field with "show" */
export function PasswordField({ label, value, onChange, autoComplete }: {
  label: string; value: string; onChange: (s: string) => void; autoComplete: 'current-password' | 'new-password' | 'one-time-code';
}) {
  const id = useId();
  const [visible, setVisible] = useState(false);
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      <div className="field-row">
        <input id={id} className="input" type={visible ? 'text' : 'password'} autoComplete={autoComplete} autoCapitalize="off" autoCorrect="off" spellCheck={false} value={value} onChange={(e) => onChange(e.target.value)} />
        <button type="button" className="link" aria-pressed={visible} onClick={() => setVisible(!visible)}>{visible ? tx('Verbergen') : tx('Anzeigen')}</button>
      </div>
    </div>
  );
}

/**
 * A phone screen (TempoVibe Seite): content in phone width with the document title, and the bottom menu of the
 * person's role with `menu` as the active item. Without `menu` (sign-in, registration) there is no menu.
 */
export function Page({ title, menu, children }: { title: string; menu?: MenuKey; children: ReactNode }) {
  useEffect(() => {
    document.title = `${title} · Tempo`;
    window.scrollTo(0, 0);
  }, [title]);
  return (
    <>
      <main className="content">{children}</main>
      {menu && <Menu active={menu} />}
    </>
  );
}

/** Link back, e.g. "← Zurück" at the top of a sub page */
export function Back({ to, children }: { to: string; children: ReactNode }) {
  return <Link to={to} className="link"><IconBack />{children}</Link>;
}

/** Notice box. `title` is bold in front. */
export function Notice({ color = 'blue', title, children, role, style }: {
  color?: 'blue' | 'green' | 'orange' | 'red'; title?: ReactNode; children?: ReactNode; role?: 'status' | 'alert'; style?: CSSProperties;
}) {
  return <div className={`notice ${color}`} role={role} style={style}>{title !== undefined && <><strong>{title}</strong>{' '}</>}{children}</div>;
}

/** Arrow at the end of a row */
export function Forward() {
  return <span className="forward"><IconForward /></span>;
}

/** List row as a link: title, line below, arrow. Use inside `<ul className="list">`. */
export function LinkRow({ to, title, sub, height = 60, warn }: { to: string; title: ReactNode; sub?: ReactNode; height?: number; warn?: boolean }) {
  return (
    <li>
      <Link to={to} className="row" style={{ minHeight: height }}>
        <span className="grow"><span className={`name${warn ? ' warn' : ''}`}>{title}</span>{sub !== undefined && <span className="small">{sub}</span>}</span>
        <Forward />
      </Link>
    </li>
  );
}

/** Check box look for rows that toggle (the row is the button) */
export function Checkmark({ on }: { on: boolean }) {
  return <span aria-hidden="true" className={`checkmark${on ? ' on' : ''}`}>{on ? '✓' : ''}</span>;
}

/** Big green check with heading for "done" screens */
export function Done({ title, children }: { title: string; children?: ReactNode }) {
  return (
    <div className="column center">
      <span className="big-circle green" aria-hidden="true"><IconCheck size={44} /></span>
      <h1 className="h1 center">{title}</h1>
      {children}
    </div>
  );
}

/** Time field with label (forgot to clock, record times, correction) */
export function TimeField({ label, value, onChange }: { label: ReactNode; value: string; onChange: (value: string) => void }) {
  const id = useId();
  return (
    <div className="field">
      <label htmlFor={id}>{label}</label>
      <input id={id} type="time" className="input" value={value} onChange={(e) => onChange(e.target.value)} />
    </div>
  );
}

/** Choice buttons, one option active */
export function Choice<T extends string | number>({ options, value, onChange, label, columns = 2, small }: {
  options: { value: T; text: string }[]; value: T | undefined; onChange: (value: T) => void; label: string; columns?: number; small?: boolean;
}) {
  return (
    <div role="group" aria-label={label} className="choices" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }}>
      {options.map((o) => (
        <button key={String(o.value)} type="button" className={`choice${small ? ' small' : ''}${columns > 1 && !small ? ' center' : ''}`} aria-pressed={value === o.value} onClick={() => onChange(o.value)}>
          {o.text}
        </button>
      ))}
    </div>
  );
}

/** PIN entry with number pad; calls onComplete with the 4-digit PIN */
export function PinPad({ onComplete, question, below }: { onComplete: (pin: string) => void; question: ReactNode; below?: ReactNode }) {
  const [pin, setPin] = useState('');
  const press = (digit: string) => {
    const next = (pin + digit).slice(0, 4);
    setPin(next);
    if (next.length === 4) {
      setTimeout(() => {
        onComplete(next);
        setPin('');
      }, 120);
    }
  };
  return (
    <>
      <div className="column center">
        <h1 className="h1 center">{question}</h1>
        {below}
        <div className="pin-dots" role="img" aria-label={tx('{0} von 4 Ziffern', pin.length)}>
          {[0, 1, 2, 3].map((i) => <span key={i} className={i < pin.length ? 'on' : ''} />)}
        </div>
      </div>
      <Spacer />
      <div className="keys">
        {['1', '2', '3', '4', '5', '6', '7', '8', '9', '', '0', '⌫'].map((key, i) =>
          key === '' ? <span key={i} /> : (
            <button key={i} type="button" className="key" aria-label={key === '⌫' ? tx('Löschen') : key} onClick={() => (key === '⌫' ? setPin(pin.slice(0, -1)) : press(key))}>{key}</button>
          ),
        )}
      </div>
    </>
  );
}

/** "Working" hint, e.g. while the server answers or the vault computes */
export function Loading({ text }: { text: string }) {
  return <p className="text center" role="status" aria-live="polite">{text}</p>;
}
