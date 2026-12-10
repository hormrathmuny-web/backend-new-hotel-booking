import PublicSiteShell from "@/components/layout/public-site-shell";

export const metadata = {
  title: "Explore Nearby | StayEasy",
  description: "Find nearby places and ask the StayEasy concierge for help planning a visit.",
};

export default function AttractionsLayout({ children }) {
  return <PublicSiteShell>{children}</PublicSiteShell>;
}
