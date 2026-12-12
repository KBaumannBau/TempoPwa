// Simple stroke icons (24 grid) from TempoVibe (src/components/Icons.tsx), draft V2.
// Names: IUhr → IconClock, IKalender → IconCalendar, IBalken → IconBars, IDokument → IconDocument, IMenue → IconMenu,
// IHaus → IconHouse, IHaken → IconCheck, ILeute → IconPeople, IWelt → IconGlobe, IFrage → IconQuestion, IInfo → IconInfo,
// IZurueck → IconBack, IWeiter → IconForward, IRunter → IconDown, IPlay, IPause, IRaucher → IconSmoking, IStop,
// IHandyWeg → IconNoPhone, IOrt → IconLocation.
import type { ReactNode } from 'react';

export interface IconProps { size?: number }

function Svg({ size = 22, strokeWidth = 2, children }: { size?: number; strokeWidth?: number; children: ReactNode }) {
  return (
    <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={strokeWidth} strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
      {children}
    </svg>
  );
}

export const IconClock = (p: IconProps) => <Svg {...p}><circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" /></Svg>;
export const IconCalendar = (p: IconProps) => <Svg {...p}><rect x="3" y="5" width="18" height="16" rx="2" /><path d="M3 10h18M8 3v4M16 3v4" /></Svg>;
export const IconBars = (p: IconProps) => <Svg {...p}><path d="M4 19V5M10 19v-8M16 19V9M22 19H2" /></Svg>;
export const IconDocument = (p: IconProps) => <Svg {...p}><path d="M6 3h9l4 4v14H6z" /><path d="M14 3v5h5M9 13h7M9 17h5" /></Svg>;
export const IconMenu = (p: IconProps) => <Svg {...p}><path d="M4 7h16M4 12h16M4 17h16" /></Svg>;
export const IconHouse = (p: IconProps) => <Svg {...p}><path d="M3 11l9-7 9 7" /><path d="M5 10v10h14V10" /></Svg>;
export const IconCheck = (p: IconProps) => <Svg {...p}><path d="M5 12.5l4.5 4.5L19 7.5" /></Svg>;
export const IconPeople = (p: IconProps) => <Svg {...p}><circle cx="9" cy="8" r="3.5" /><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6" /><path d="M16 4.5a3.5 3.5 0 010 7M18 14.3c2 .8 3.5 2.8 3.5 5.7" /></Svg>;
export const IconGlobe = (p: IconProps) => <Svg {...p}><circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18" /></Svg>;
export const IconQuestion = (p: IconProps) => <Svg {...p}><circle cx="12" cy="12" r="9" /><path d="M9.5 9.5a2.5 2.5 0 114 2c-.9.6-1.5 1.1-1.5 2.5M12 17v.5" /></Svg>;
export const IconInfo = (p: IconProps) => <Svg size={p.size ?? 18} strokeWidth={2.2}><circle cx="12" cy="12" r="9" /><path d="M12 11v5M12 7.5v.5" /></Svg>;
export const IconBack = (p: IconProps) => <Svg size={p.size ?? 20} strokeWidth={2.5}><path d="M15 5l-7 7 7 7" /></Svg>;
export const IconForward = (p: IconProps) => <Svg size={p.size ?? 18} strokeWidth={2.5}><path d="M9 5l7 7-7 7" /></Svg>;
export const IconDown = (p: IconProps) => <Svg size={p.size ?? 20} strokeWidth={2.5}><path d="M6 9l6 6 6-6" /></Svg>;
export const IconPlay = ({ size = 34 }: IconProps) => <svg width={size} height={size} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4.5v15l12-7.5z" /></svg>;
export const IconPause = ({ size = 30 }: IconProps) => <svg width={size} height={size} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6" y="4.5" width="4" height="15" rx="1" /><rect x="14" y="4.5" width="4" height="15" rx="1" /></svg>;
export const IconSmoking = ({ size = 26 }: IconProps) => <svg width={size} height={size} viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth={2} strokeLinecap="round" aria-hidden="true"><rect x="2.5" y="14" width="15" height="4" rx="1" /><path d="M13 14v4M20 14v4M17.5 4c0 2 2 2 2 4s-2 2-2 4M21 5c0 1.5 1 1.5 1 3" /></svg>;
export const IconStop = ({ size = 28 }: IconProps) => <svg width={size} height={size} viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="5.5" y="5.5" width="13" height="13" rx="2" /></svg>;
export const IconNoPhone = (p: IconProps) => <Svg size={p.size ?? 40} strokeWidth={2.2}><rect x="7" y="2.5" width="10" height="19" rx="2" /><path d="M4 4l16 16" /></Svg>;
export const IconLocation = (p: IconProps) => <Svg {...p}><path d="M12 21s-7-6.2-7-11.5A7 7 0 0119 9.5C19 14.8 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></Svg>;
