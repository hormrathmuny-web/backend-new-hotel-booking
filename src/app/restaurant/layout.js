import PublicSiteShell from "@/components/layout/public-site-shell";

export const metadata = {
  title: "Restaurant | StayEasy",
  description: "Explore dining at StayEasy and request a restaurant reservation.",
};

export default function RestaurantLayout({ children }) {
  return <PublicSiteShell>{children}</PublicSiteShell>;
}
