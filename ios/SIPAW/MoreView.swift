import SwiftUI
import StoreKit

struct MoreView: View {
    @EnvironmentObject var api: API
    @State private var askLogout = false
    @State private var showPlus = false

    private let orange = Color(hex: 0xF2873A)

    var body: some View {
        NavigationStack {
            ScrollView {
                VStack(alignment: .leading, spacing: 14) {
                    Text("More").font(.system(size: 32, weight: .heavy, design: .rounded)).foregroundStyle(orange)
                        .padding(.top, 8)

                    // Who is signed in
                    HStack(spacing: 14) {
                        Image("SipoHead").resizable().scaledToFit().frame(width: 58, height: 58)
                            .padding(4).background(Color.white, in: Circle())
                            .overlay(Circle().stroke(Color(hex: 0xFFE3C6), lineWidth: 3))
                        VStack(alignment: .leading, spacing: 2) {
                            Text(api.name.isEmpty ? "Hi there" : "Hi, \(api.name)").font(.system(size: 20, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text)
                            Text("SIPO is looking after your pets").font(.system(size: 13, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                        }
                        Spacer(minLength: 0)
                    }
                    .padding(.vertical, 4)

                    if api.accessState == "trial" || (api.accessState == "expired" && !api.paidPlus) {
                        trialBanner
                    }

                    card("Your plan") {
                        NavigationLink { PlusView() } label: {
                            row("star.fill", .blue, "SIPAW Plus", api.planLabel)
                        }
                    }

                    card("SIPAW") {
                        web("Lost pet", "lost.php", "mappin", .red, "One tap alerts neighbours")
                        divider
                        web("Walks and daily life", "daily.php", "figure.walk", .green, "Bathroom, walks, grooming")
                        divider
                        web("Expenses", "finance.php", "wallet.bifold", .green, "What you spend on your pets")
                        divider
                        web("Rewards", "rewards.php", "pawprint.fill", .orange, "Paw coins and invite friends")
                        divider
                        web("Take the tour", "tour.php", "lightbulb", .blue, "See what SIPAW can do")
                    }

                    card("Account") {
                        web("Settings", "settings.php", "gearshape", .orange, "Profile, pets, notifications")
                        divider
                        web("Help and support", "support.php", "bubble.left", .blue, "We reply within 7 days")
                    }

                    Button { askLogout = true } label: {
                        Text("Log out").font(.system(size: 16, weight: .heavy, design: .rounded))
                            .frame(maxWidth: .infinity, minHeight: 48)
                            .background(Color.white, in: Capsule())
                            .overlay(Capsule().stroke(Theme.edge, lineWidth: 1.5))
                            .foregroundStyle(Theme.text)
                    }
                    NavigationLink { WebScreen(path: "settings.php#danger", title: "Delete my account") } label: {
                        Text("Delete my account").font(.system(size: 14, weight: .bold, design: .rounded))
                            .foregroundStyle(Color(hex: 0xD93036)).frame(maxWidth: .infinity, minHeight: 44)
                    }
                }
                .padding(.horizontal, 20)
                .padding(.bottom, 24)
            }
            .background(Theme.bg.ignoresSafeArea())
            .overlay(alignment: .top) { GeometryReader { g in Theme.bg.frame(height: g.safeAreaInsets.top).offset(y: -g.safeAreaInsets.top) }.allowsHitTesting(false) }   // keeps scrolled rows from showing under the clock
            .toolbar(.hidden, for: .navigationBar)
            .navigationDestination(isPresented: $showPlus) { PlusView() }
            .onAppear { if api.openPlus { api.openPlus = false; showPlus = true } }
            .onChange(of: api.openPlus) { _, now in if now { api.openPlus = false; showPlus = true } }
            .sheet(isPresented: $askLogout) { LogoutSheet().presentationDetents([.medium]) }
        }
    }

    enum Tint { case blue, orange, green, red
        var fg: Color { switch self { case .blue: Color(hex: 0x2E6AFF); case .orange: Color(hex: 0xF2873A); case .green: Color(hex: 0x1F9D6B); case .red: Color(hex: 0xEF3B3B) } }
        var bg: Color { switch self { case .blue: Color(hex: 0xE4ECFF); case .orange: Color(hex: 0xFFE9D3); case .green: Color(hex: 0xDDF5EA); case .red: Color(hex: 0xFFE2DC) } }
    }

    private var divider: some View { Rectangle().fill(Theme.line).frame(height: 1).padding(.leading, 56) }

    private func card<C: View>(_ title: String, @ViewBuilder _ content: () -> C) -> some View {
        VStack(alignment: .leading, spacing: 4) {
            Text(title).font(.system(size: 19, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text).padding(.bottom, 4)
            content()
        }
        .padding(.horizontal, 16).padding(.vertical, 14)
        .frame(maxWidth: .infinity, alignment: .leading)
        .background(Color.white, in: RoundedRectangle(cornerRadius: 20, style: .continuous))
        .shadow(color: Color(red: 0.59, green: 0.35, blue: 0.12).opacity(0.09), radius: 13, y: 8)
    }

    private func row(_ icon: String, _ tint: Tint, _ title: String, _ detail: String) -> some View {
        HStack(spacing: 14) {
            Image(systemName: icon).font(.system(size: 19, weight: .semibold)).foregroundStyle(tint.fg)
                .frame(width: 42, height: 42).background(tint.bg, in: RoundedRectangle(cornerRadius: 12, style: .continuous))
            VStack(alignment: .leading, spacing: 1) {
                Text(title).font(.system(size: 15.5, weight: .bold, design: .rounded)).foregroundStyle(Theme.text)
                Text(detail).font(.system(size: 12.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
            }
            Spacer(minLength: 0)
            Image(systemName: "chevron.right").font(.system(size: 14, weight: .bold)).foregroundStyle(Color(hex: 0xC4B3A0))
        }
        .padding(.vertical, 6)
        .contentShape(Rectangle())
    }

    private func web(_ title: String, _ path: String, _ icon: String, _ tint: Tint, _ detail: String) -> some View {
        NavigationLink { WebScreen(path: path, title: title) } label: { row(icon, tint, title, detail) }
            .buttonStyle(.plain)
    }
}

/// Plus, paid on the website Billing page.
extension MoreView {
    /// Free trial at a glance: days left with a small bar, or "trial ended" with the way to Plus.
    var trialBanner: some View {
        let ended = api.accessState == "expired"
        let left = max(0, api.trialDaysLeft ?? 0)
        let total = max(1, api.trialDays)
        return Button { showPlus = true } label: {
            VStack(alignment: .leading, spacing: 10) {
                HStack(spacing: 12) {
                    Image(systemName: ended ? "exclamationmark.circle.fill" : "gift.fill").font(.system(size: 22, weight: .semibold))
                        .foregroundStyle(ended ? Color(hex: 0xB4232A) : orange)
                    VStack(alignment: .leading, spacing: 2) {
                        Text(ended ? "Your free trial has ended" : "Free trial: \(left) \(left == 1 ? "day" : "days") left")
                            .font(.system(size: 17, weight: .heavy, design: .rounded)).foregroundStyle(Theme.text)
                        Text(ended ? "Subscribe to keep SIPO and your pet's care going" : "Everything is on. Plus keeps it going after.")
                            .font(.system(size: 13, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                    }
                    Spacer(minLength: 0)
                    Image(systemName: "chevron.right").font(.system(size: 14, weight: .bold)).foregroundStyle(Theme.sub)
                }
                if !ended {
                    GeometryReader { g in
                        ZStack(alignment: .leading) {
                            Capsule().fill(Color(hex: 0xFFE3C6))
                            Capsule().fill(orange).frame(width: g.size.width * CGFloat(min(total, max(0, total - left))) / CGFloat(total))
                        }
                    }
                    .frame(height: 8)
                    .accessibilityHidden(true)
                }
            }
            .padding(16)
            .background(ended ? Color(hex: 0xFDECEC) : Color(hex: 0xFFF3E6), in: RoundedRectangle(cornerRadius: 20, style: .continuous))
            .overlay(RoundedRectangle(cornerRadius: 20, style: .continuous).stroke(ended ? Color(hex: 0xF3B7B7) : Color(hex: 0xF7C99A), lineWidth: 1.5))
        }
        .buttonStyle(.plain)
        .accessibilityHint("Opens SIPAW Plus")
    }
}

struct PlusView: View {
    @EnvironmentObject var api: API

    /// Plus is paid on the website's Billing page (Square: card or Apple Pay, coupons, paw coins), shown here signed in.
    /// Coming back re-reads the account, so a payment unlocks the app right away.
    var body: some View {
        WebScreen(path: "billing.php", title: "SIPAW Plus")
            .onDisappear { Task { try? await api.loadMe() } }
    }
}

/// Log out asks once, with SIPO waving goodbye (same as the website).
struct LogoutSheet: View {
    @EnvironmentObject var api: API
    @Environment(\.dismiss) private var dismiss
    var body: some View {
        VStack(spacing: 12) {
            Image("SipoWave").resizable().scaledToFit().frame(height: 170).accessibilityLabel("SIPO waving goodbye")
            Text("Leaving already?").font(.title2.weight(.black))
            Text("I’ll keep your pet’s records safe until you come back.").multilineTextAlignment(.center).foregroundStyle(Theme.sub)
            Button { dismiss() } label: {
                Text("Stay").font(.body.weight(.heavy)).frame(maxWidth: .infinity, minHeight: 50)
                    .background(Theme.blue, in: RoundedRectangle(cornerRadius: 18)).foregroundStyle(.white)
            }
            Button { Task { await api.logout() } } label: {
                Text("Log out").font(.body.weight(.heavy)).frame(maxWidth: .infinity, minHeight: 50)
                    .overlay(RoundedRectangle(cornerRadius: 18).stroke(Theme.edge, lineWidth: 1.5)).foregroundStyle(Theme.text)
            }
        }
        .padding(24)
        .frame(maxWidth: .infinity, maxHeight: .infinity)
        .background(Theme.bg)
    }
}
