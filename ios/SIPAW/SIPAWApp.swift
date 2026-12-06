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
                .onReceive(NotificationCenter.default.publisher(for: .sipawSignedOut)) { _ in
                    if api.loggedIn { Task { await api.logout() } }   // a web page signed out: back to the app's login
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
    @Environment(\.scenePhase) private var phase
    @State private var tab: AppTab = .home

    /// Trial over and no Plus: everything except More (Plus, Lost pet, Settings, Log out) waits behind the paywall.
    private var locked: Bool { api.accessState == "expired" && !api.paidPlus }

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
        .overlay { if locked && tab != .more { TrialEndedView(tab: $tab).transition(.opacity) } }
        PetTabBar(tab: $tab)
        }
        .task { _ = try? await api.loadMe() }
        .onChange(of: phase) { _, now in if now == .active { Task { _ = try? await api.loadMe() } } }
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

/// Shown on Home, Health, SIPO and Routines once the free trial is over and there is no Plus.
struct TrialEndedView: View {
    @EnvironmentObject var api: API
    @EnvironmentObject var store: StoreManager
    @Binding var tab: AppTab
    @State private var showLost = false

    var body: some View {
        ScrollView {
            VStack(spacing: 16) {
                Image("SipoWave").resizable().scaledToFit().frame(height: 170).padding(.top, 24)
                Text("Your free trial has ended").font(.system(size: 26, weight: .heavy, design: .rounded))
                    .foregroundStyle(Theme.text).multilineTextAlignment(.center)
                Text("Thank you for trying SIPAW. Subscribe to SIPAW Plus to keep SIPO, health, routines and reminders going. Everything you saved is kept.")
                    .font(.system(size: 15.5, weight: .medium, design: .rounded)).foregroundStyle(Theme.sub)
                    .multilineTextAlignment(.center).padding(.horizontal, 8)
                Button { tab = .more; api.openPlus = true } label: {
                    Text("Get SIPAW Plus").font(.system(size: 17, weight: .heavy, design: .rounded))
                        .frame(maxWidth: .infinity, minHeight: 52).background(Theme.blue, in: Capsule()).foregroundStyle(.white)
                }
                Button { Task { await store.restore() } } label: {
                    Text("Restore purchases").font(.system(size: 15, weight: .heavy, design: .rounded))
                        .frame(maxWidth: .infinity, minHeight: 46)
                        .background(Color.white, in: Capsule()).overlay(Capsule().stroke(Theme.edge, lineWidth: 1.5))
                        .foregroundStyle(Theme.text)
                }.disabled(store.busy)
                if !store.message.isEmpty {
                    Text(store.message).font(.system(size: 13, weight: .semibold, design: .rounded))
                        .foregroundStyle(store.failed ? Color(hex: 0xB4232A) : Theme.text).multilineTextAlignment(.center)
                }
                Button { showLost = true } label: {
                    Label("Pet lost? Lost mode stays free", systemImage: "mappin.and.ellipse")
                        .font(.system(size: 15, weight: .heavy, design: .rounded)).foregroundStyle(Color(hex: 0xB4232A))
                        .frame(minHeight: 44)
                }
            }
            .padding(.horizontal, 24).padding(.bottom, 24)
            .frame(maxWidth: 520).frame(maxWidth: .infinity)
        }
        .background(Theme.bg.ignoresSafeArea())
        .sheet(isPresented: $showLost) { NavigationStack { WebScreen(path: "lost.php") } }
    }
}
