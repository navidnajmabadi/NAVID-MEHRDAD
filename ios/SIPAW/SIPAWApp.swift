import SwiftUI

@main
struct SIPAWApp: App {
    @StateObject private var api = API()
    @StateObject private var store = StoreManager()

    var body: some Scene {
        WindowGroup {
            RootView()
                .fontDesign(.rounded)
                .tint(Theme.blue)
                .preferredColorScheme(.light)
                .environmentObject(api)
                .environmentObject(store)
                .task {
                    await api.restore()
                    if api.loggedIn { store.start(api: api) }
                }
                .onChange(of: api.loggedIn) { _, now in
                    if now { store.start(api: api) }
                }
        }
    }
}

struct RootView: View {
    @EnvironmentObject var api: API

    var body: some View {
        if !api.checked {
            VStack(spacing: 18) {
                Image("SipoWave").resizable().scaledToFit().frame(height: 220)
                Wordmark(width: 120)
                PawTrail(size: 130)
            }
            .frame(maxWidth: .infinity, maxHeight: .infinity)
            .background(Theme.bg.ignoresSafeArea())
        } else if api.loggedIn && !api.onboarded {
            OnboardingView()
        } else if api.loggedIn {
            MainTabs()
        } else {
            LoginView()
        }
    }
}

enum AppTab: Hashable { case home, health, sipo, routines, more }

/// Option B: Home, Health, SIPO (raised, in the middle), Routines, More.
struct MainTabs: View {
    @EnvironmentObject var api: API
    @State private var tab: AppTab = .home

    var body: some View {
        // The bar sits below the pages (not over them), so each page's own floating SIPO stays visible.
        VStack(spacing: 0) {
        TabView(selection: $tab) {
            WebScreen(path: "dashboard.php").tag(AppTab.home).toolbar(.hidden, for: .tabBar)
            WebScreen(path: "care.php").tag(AppTab.health).toolbar(.hidden, for: .tabBar)
            ChatView().tag(AppTab.sipo).toolbar(.hidden, for: .tabBar)
            WebScreen(path: "routines.php").tag(AppTab.routines).toolbar(.hidden, for: .tabBar)
            MoreView().tag(AppTab.more).toolbar(.hidden, for: .tabBar)
        }
        PetTabBar(tab: $tab)
        }
        .onReceive(NotificationCenter.default.publisher(for: .sipawOpenPlus)) { _ in tab = .more; api.openPlus = true }
    }
}

struct PetTabBar: View {
    @Binding var tab: AppTab

    var body: some View {
        HStack(alignment: .bottom, spacing: 0) {
            item(.home, "Home", "house.fill")
            item(.health, "Health", "heart.fill")
            Button { tab = .sipo } label: {
                Image("SipoHappy").resizable().scaledToFit().frame(width: 52, height: 52)
                    .frame(width: 76, height: 62)
                    .background(Theme.text, in: UnevenRoundedRectangle(topLeadingRadius: 38, bottomLeadingRadius: 30, bottomTrailingRadius: 30, topTrailingRadius: 38))
                    .overlay(UnevenRoundedRectangle(topLeadingRadius: 38, bottomLeadingRadius: 30, bottomTrailingRadius: 30, topTrailingRadius: 38).stroke(tab == .sipo ? Theme.blue : Theme.text, lineWidth: 3))
                    .offset(y: -18)
            }
            .frame(maxWidth: .infinity)
            .accessibilityLabel("SIPO chat")
            item(.routines, "Routines", "list.bullet")
            item(.more, "More", "ellipsis")
        }
        .padding(.top, 8)
        .padding(.bottom, 2)
        .background(Theme.panel.ignoresSafeArea(edges: .bottom))
        .overlay(alignment: .top) { Rectangle().fill(Theme.text).frame(height: 2.5) }
    }

    private func item(_ t: AppTab, _ title: String, _ icon: String) -> some View {
        Button { tab = t } label: {
            VStack(spacing: 3) {
                Image(systemName: icon).font(.system(size: 20, weight: .semibold))
                Text(title).font(.caption2.weight(.heavy))
            }
            .foregroundStyle(tab == t ? Theme.blue : Theme.sub)
            .frame(maxWidth: .infinity, minHeight: 48)
        }
        .accessibilityAddTraits(tab == t ? .isSelected : [])
    }
}
